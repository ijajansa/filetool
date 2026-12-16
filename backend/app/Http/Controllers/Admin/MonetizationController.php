<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccessAdministration;
use App\Services\RevenueReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MonetizationController extends Controller
{
    public function index()
    {
        $adEnabled = (bool) DB::table('platform_flags')->where('name', 'advertisements')->value('enabled');
        $partners = DB::table('affiliate_partners')->orderBy('name')->get();
        $campaigns = DB::table('campaigns')->latest('id')->get();
        $plans = DB::table('api_plans')->orderBy('name')->get();
        $customers = User::role('Customer')->orderBy('name')->get(['id', 'name']);
        $invoices = DB::table('api_invoices')->latest('id')->limit(50)->get();
        $payments = DB::table('api_payments')->latest('id')->limit(50)->get();
        $entries = DB::table('revenue_entries')->latest('id')->limit(30)->get();
        $report = RevenueReport::rows();

        return view('admin.monetization.index', compact('adEnabled', 'partners', 'campaigns', 'plans', 'customers', 'invoices', 'payments', 'entries', 'report'));
    }

    public function ads(Request $request)
    {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $validated): void {
            DB::table('platform_flags')->upsert([['name' => 'advertisements', 'enabled' => $validated['enabled']]], 'name', ['enabled']);
            AccessAdministration::audit($request, 'advertisements.updated', 'site');
        });

        return back()->with('success', 'Advertisement setting saved.');
    }

    public function partner(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $this->insert($request, 'affiliate_partners', 'affiliate_partner.created', $data);

        return back()->with('success', 'Affiliate partner added.');
    }

    public function campaign(Request $request)
    {
        $id = $request->integer('campaign_id') ?: null;
        $channel = $request->input('channel');
        $data = $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'channel' => ['required', Rule::in(['advertising', 'affiliate', 'sponsorship'])],
            'name' => ['required', 'string', 'max:255'],
            'placement' => ['required', Rule::in(['home', 'tool'])],
            'is_active' => ['required', 'boolean'],
            'affiliate_partner_id' => [Rule::requiredIf($channel === 'affiliate'), 'nullable', 'exists:affiliate_partners,id'],
            'target_url' => [Rule::requiredIf($channel !== 'advertising'), 'nullable', 'url:https', 'max:2048'],
            'image_url' => ['nullable', 'url:https', 'max:2048'],
            'ad_markup' => [Rule::requiredIf($channel === 'advertising' && blank($request->input('adsense_client'))), 'nullable', 'string', 'max:16000'],
            'adsense_client' => ['nullable', 'required_with:adsense_slot', 'regex:/^ca-pub-[0-9]{16}$/'],
            'adsense_slot' => ['nullable', 'required_with:adsense_client', 'regex:/^[0-9]{1,20}$/'],
        ]);
        unset($data['campaign_id']);
        foreach (['affiliate_partner_id', 'target_url', 'image_url', 'ad_markup', 'adsense_client', 'adsense_slot'] as $field) {
            $data[$field] ??= null;
        }
        DB::transaction(function () use ($request, $data, $id): void {
            if ($data['adsense_client'] && DB::table('campaigns')->whereNotNull('adsense_client')
                ->where('adsense_client', '!=', $data['adsense_client'])
                ->when($id, fn ($query) => $query->where('id', '!=', $id))->exists()) {
                throw ValidationException::withMessages(['adsense_client' => 'Use the same publisher ID across AdSense placements.']);
            }
            if ($id) {
                $existing = DB::table('campaigns')->where('id', $id)->lockForUpdate()->first();
                abort_unless($existing && $existing->channel === $data['channel'], 422, 'A campaign channel cannot be changed.');
                DB::table('campaigns')->where('id', $id)->update($data);
            } else {
                $id = DB::table('campaigns')->insertGetId($data);
            }
            AccessAdministration::audit($request, 'campaign.saved', $id);
        });

        return back()->with('success', 'Campaign saved.');
    }

    public function plan(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['nullable', 'exists:api_plans,id'],
            'name' => ['required', 'string', 'max:255'],
            'monthly_quota' => ['required', 'integer', 'between:1,10000000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $id = $data['plan_id'] ?? null;
        unset($data['plan_id']);
        DB::transaction(function () use ($request, $data, $id): void {
            if ($id) {
                DB::table('api_plans')->where('id', $id)->update($data);
            } else {
                $id = DB::table('api_plans')->insertGetId($data);
            }
            AccessAdministration::audit($request, 'api_plan.saved', $id);
        });

        return back()->with('success', 'API plan saved.');
    }

    public function invoice(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'reference' => ['required', 'string', 'max:255', 'unique:api_invoices,reference'],
            'currency' => ['required', Rule::in(['AED', 'USD', 'EUR', 'GBP'])],
            'amount' => $this->amountRules(),
            'state' => ['required', Rule::in(['draft', 'issued'])],
        ]);
        abort_unless(User::findOrFail($data['user_id'])->hasRole('Customer'), 422);
        $data['amount_minor'] = $this->minorUnits($data['amount']);
        unset($data['amount']);
        $this->insert($request, 'api_invoices', 'api_invoice.created', $data + ['created_at' => now()]);

        return back()->with('success', 'Invoice recorded.');
    }

    public function issueInvoice(Request $request, int $invoice)
    {
        DB::transaction(function () use ($request, $invoice): void {
            abort_unless(DB::table('api_invoices')->where(['id' => $invoice, 'state' => 'draft'])->update(['state' => 'issued']) === 1, 404);
            AccessAdministration::audit($request, 'api_invoice.issued', $invoice);
        });

        return back()->with('success', 'Invoice issued.');
    }

    public function payment(Request $request)
    {
        $data = $request->validate([
            'api_invoice_id' => ['required', 'exists:api_invoices,id'],
            'reference' => ['required', 'string', 'max:255', 'unique:api_payments,reference'],
            'amount' => $this->amountRules(),
        ]);
        DB::transaction(function () use ($request, $data): void {
            $invoice = DB::table('api_invoices')->where('id', $data['api_invoice_id'])->lockForUpdate()->first();
            abort_unless($invoice?->state === 'issued', 422, 'Payments require an issued invoice.');
            $amount = $this->minorUnits($data['amount']);
            $paid = DB::table('api_payments')->where('api_invoice_id', $invoice->id)->sum('amount_minor');
            if ($paid + $amount > $invoice->amount_minor) {
                throw ValidationException::withMessages(['amount' => 'The payment exceeds the outstanding balance.']);
            }
            $id = DB::table('api_payments')->insertGetId([
                'api_invoice_id' => $invoice->id,
                'reference' => $data['reference'],
                'amount_minor' => $amount,
                'received_at' => now(),
            ]);
            AccessAdministration::audit($request, 'api_payment.recorded', $id);
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function revenue(Request $request)
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['advertising', 'affiliate', 'sponsorship'])],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'description' => ['required', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['AED', 'USD', 'EUR', 'GBP'])],
            'amount' => $this->amountRules(),
            'state' => ['required', Rule::in(['estimated', 'confirmed', 'received'])],
        ]);
        if (isset($data['campaign_id'])) {
            abort_unless(DB::table('campaigns')->where(['id' => $data['campaign_id'], 'channel' => $data['channel']])->exists(), 422);
        }
        $data['amount_minor'] = $this->minorUnits($data['amount']);
        unset($data['amount']);
        $this->insert($request, 'revenue_entries', 'revenue.recorded', $data + ['created_at' => now()]);

        return back()->with('success', 'Revenue entry recorded.');
    }

    private function insert(Request $request, string $table, string $event, array $values): void
    {
        DB::transaction(function () use ($request, $table, $event, $values): void {
            $id = DB::table($table)->insertGetId($values);
            AccessAdministration::audit($request, $event, $id);
        });
    }

    private function amountRules(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'between:0.01,100000000'];
    }

    private function minorUnits(string|int|float $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
