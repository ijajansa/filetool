<?php

namespace App\Http\Controllers;

use App\Models\ProcessingJob;
use App\Models\User;
use App\Services\AccessAdministration;
use App\Services\BusinessApi;
use App\Services\CatalogSeo;
use App\Services\ProcessingTools;
use App\Services\SystemControls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class CustomerAccountController extends Controller
{
    public function registration()
    {
        $this->requireRegistration();

        return view('public.customer-register', ['seo' => CatalogSeo::page('Create an account', 'Create a fileTool customer account.')]);
    }

    public function register(Request $request)
    {
        $this->requireRegistration();
        AccessAdministration::assertAddressAllowed($request);
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);

        $customer = DB::transaction(fn () => User::create($attributes)->assignRole(Role::findOrCreate('Customer', 'web')));
        Auth::login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function index(Request $request)
    {
        $customer = $this->customer($request);
        $controls = SystemControls::current();
        $history = $customer->keep_processing_history ? ProcessingJob::where('user_id', $customer->id)
            ->where('show_in_customer_history', true)->latest()->paginate(10) : null;
        $downloadLinks = [];
        foreach ($history ?? [] as $job) {
            $expires = $job->created_at->copy()->addHours($controls['retention_hours']);
            if ($job->status === 'SUCCESS' && $expires->isFuture()) {
                $downloadLinks[$job->id] = URL::temporarySignedRoute(ProcessingTools::family($job->operation).'.web.download', $expires,
                    ['jobId' => $job->id, 'task' => $job->operation], absolute: false);
            }
        }

        $currentSession = $request->session()->getId();
        $sessions = config('session.driver') === 'database'
            ? $this->sessions()->where('user_id', $customer->id)
                ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)
                ->latest('last_activity')->get(['id', 'last_activity', 'user_agent'])
            : null;
        $plan = $customer->api_plan_id !== null
            ? DB::table('api_plans')->where('id', $customer->api_plan_id)->first() : null;
        $apiJobs = DB::table('api_usage')->where(['user_id' => $customer->id, 'period' => BusinessApi::period()])->value('jobs') ?? 0;
        $keys = $customer->tokens()->where('name', 'Business API')->latest()->get(['id', 'last_used_at', 'created_at']);
        $seo = CatalogSeo::page('Your account', 'Manage your fileTool customer account.');

        return response()->view('public.customer-account', compact('customer', 'controls', 'history', 'downloadLinks', 'currentSession', 'sessions', 'plan', 'apiJobs', 'keys', 'seo'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $customer = $this->customer($request);
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($customer)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        unset($attributes['current_password']);
        if (! filled($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }
        $changedPassword = isset($attributes['password']);
        $customer->fill($attributes);
        if ($customer->isDirty('email')) {
            $customer->email_verified_at = null;
        }
        if ($changedPassword) {
            $customer->setRememberToken(Str::random(60));
        }
        $customer->saveOrFail();
        if ($changedPassword && config('session.driver') === 'database') {
            $this->sessions()->where('user_id', $customer->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate($changedPassword);

        return back()->with('success', 'Account settings saved.');
    }

    public function preferences(Request $request)
    {
        $customer = $this->customer($request);
        $request->validate(['keep_processing_history' => ['required', 'boolean']]);
        DB::transaction(function () use ($customer, $request): void {
            $enabled = $request->boolean('keep_processing_history');
            $customer->forceFill(['keep_processing_history' => $enabled])->saveOrFail();
            if (! $enabled) {
                ProcessingJob::where('user_id', $customer->id)->update(['show_in_customer_history' => false]);
            }
        });

        return back()->with('success', 'History preference saved.');
    }

    public function revokeSession(Request $request, string $session)
    {
        $customer = $this->customer($request);
        abort_unless(config('session.driver') === 'database', 404);
        abort_if($session === $request->session()->getId(), 422, 'Use sign out to end this session.');
        abort_unless($this->sessions()->where(['id' => $session, 'user_id' => $customer->id])->delete() === 1, 404);

        return back()->with('success', 'Session signed out.');
    }

    public function issueKey(Request $request)
    {
        $customer = $this->customer($request);
        $settings = SystemControls::current();
        abort_unless($settings['api_enabled'] && DB::table('api_plans')->where(['id' => $customer->api_plan_id, 'is_active' => true])->exists(), 403);
        $token = $customer->createToken('Business API', ['pdf:process']);
        AccessAdministration::audit($request, 'customer.api_key_issued', $token->accessToken->id);

        return response()->view('public.customer-key', [
            'seo' => CatalogSeo::page('API key', 'Copy your personal API key.'),
            'key' => $token->plainTextToken,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function revokeKey(Request $request, int $key)
    {
        $customer = $this->customer($request);
        abort_unless($customer->tokens()->whereKey($key)->where('name', 'Business API')->delete() === 1, 404);
        AccessAdministration::audit($request, 'customer.api_key_revoked', $key);

        return back()->with('success', 'API key revoked.');
    }

    private function customer(Request $request): User
    {
        AccessAdministration::assertAddressAllowed($request);
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Customer') && $user->blocked_at === null, 403);

        return $user;
    }

    private function sessions()
    {
        return DB::connection(config('session.connection'))->table(config('session.table'));
    }

    private function requireRegistration(): void
    {
        $controls = SystemControls::current();
        abort_if($controls['emergency_maintenance'], 503);
        abort_unless($controls['registration_enabled'], 403, 'Customer registration is temporarily disabled.');
    }
}
