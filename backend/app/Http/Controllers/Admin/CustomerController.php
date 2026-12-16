<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccessAdministration;
use App\Services\BusinessApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;
        $customers = User::role('Customer')->when($search, fn ($query) => $query->where(
            fn ($parts) => $parts->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"),
        ))->latest()->paginate(20)->withQueryString();
        $usage = DB::table('processing_jobs')->whereIn('user_id', $customers->pluck('id'))
            ->selectRaw('user_id, COUNT(*) AS jobs')->groupBy('user_id')->pluck('jobs', 'user_id');
        $apiUsage = DB::table('api_usage')->whereIn('user_id', $customers->pluck('id'))
            ->where('period', BusinessApi::period())->pluck('jobs', 'user_id');
        $keys = DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())
            ->whereIn('tokenable_id', $customers->pluck('id'))->where('name', 'Business API')
            ->latest()->get(['id', 'tokenable_id', 'created_at', 'last_used_at'])->groupBy('tokenable_id');
        $plans = DB::table('api_plans')->where('is_active', true)->orderBy('name')->get();
        $addresses = DB::table('blocked_addresses')->latest()->get();
        $audits = DB::table('administrative_audits')->latest()->limit(20)->get();

        return view('admin.customers.index', compact('customers', 'usage', 'apiUsage', 'plans', 'addresses', 'audits', 'keys'));
    }

    public function store(Request $request)
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);
        DB::transaction(function () use ($request, $attributes): void {
            $role = Role::findOrCreate('Customer', 'web');
            $user = User::create($attributes)->assignRole($role);
            AccessAdministration::audit($request, 'customer.created', $user->id);
        });

        return back()->with('success', 'Customer account created.');
    }

    public function access(Request $request, User $customer)
    {
        abort_unless($customer->hasRole('Customer') && ! $customer->hasAnyRole(['Super Admin', 'Admin', 'Staff', 'Support', 'Finance Manager']), 404);
        $data = $request->validate([
            'blocked' => ['required', 'boolean'],
            'api_plan_id' => ['nullable', 'exists:api_plans,id'],
        ]);
        DB::transaction(function () use ($request, $customer, $data): void {
            $customer->forceFill([
                'blocked_at' => $data['blocked'] ? ($customer->blocked_at ?? now()) : null,
                'api_plan_id' => $data['api_plan_id'] ?? null,
            ])->saveOrFail();
            if ($data['blocked']) {
                $customer->tokens()->where('name', 'Business API')->delete();
            }
            AccessAdministration::audit($request, 'customer.access_updated', $customer->id);
        });

        return back()->with('success', 'Customer access updated.');
    }

    public function issueKey(Request $request, User $customer)
    {
        abort_unless($customer->hasRole('Customer') && $customer->blocked_at === null && $customer->api_plan_id, 403);
        $key = DB::transaction(function () use ($request, $customer) {
            $token = $customer->createToken('Business API', ['pdf:process']);
            AccessAdministration::audit($request, 'api_key.issued', $token->accessToken->id);

            return $token->plainTextToken;
        });

        return response()->view('admin.customers.key', compact('customer', 'key'))->header('Cache-Control', 'private, no-store');
    }

    public function revokeKeys(Request $request, User $customer)
    {
        abort_unless($customer->hasRole('Customer'), 404);
        DB::transaction(function () use ($request, $customer): void {
            $customer->tokens()->where('name', 'Business API')->delete();
            AccessAdministration::audit($request, 'api_keys.revoked', $customer->id);
        });

        return back()->with('success', 'Business API keys revoked.');
    }

    public function revokeKey(Request $request, User $customer, int $key)
    {
        abort_unless($customer->hasRole('Customer'), 404);
        DB::transaction(function () use ($request, $customer, $key): void {
            abort_unless($customer->tokens()->whereKey($key)->where('name', 'Business API')->delete() === 1, 404);
            AccessAdministration::audit($request, 'api_key.revoked', $key);
        });

        return back()->with('success', 'Business API key revoked.');
    }

    public function blockAddress(Request $request)
    {
        $address = $request->validate(['address' => ['required', 'ip']])['address'];
        $key = AccessAdministration::addressKey($address);
        DB::transaction(function () use ($request, $address, $key): void {
            DB::table('blocked_addresses')->insertOrIgnore(['address_key' => $key, 'address' => $address, 'created_at' => now()]);
            AccessAdministration::audit($request, 'address.blocked', $key);
        });

        return back()->with('success', 'IP address blocked.');
    }

    public function unblockAddress(Request $request, string $address)
    {
        DB::transaction(function () use ($request, $address): void {
            DB::table('blocked_addresses')->where('address_key', $address)->delete();
            AccessAdministration::audit($request, 'address.unblocked', $address);
        });

        return back()->with('success', 'IP address unblocked.');
    }
}
