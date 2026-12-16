<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccessAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffAccessController extends Controller
{
    public const ROLES = ['Customer', 'Support', 'Finance Manager', 'Admin', 'Super Admin'];

    private const MANAGEABLE_PERMISSIONS = [
        'dashboard.view', 'users.view', 'users.create', 'users.update',
        'categories.view', 'categories.create', 'categories.update', 'categories.delete',
        'tools.view', 'tools.create', 'tools.update', 'tools.delete',
        'jobs.view', 'reports.view', 'revenue.view', 'billing.manage', 'advertisements.manage',
    ];

    public function index(Request $request)
    {
        $roles = self::ROLES;
        $users = User::with(['roles', 'permissions'])->where('id', '!=', $request->user()->id)->latest()->paginate(20);

        return view('admin.system.people', [
            'users' => $users, 'roles' => $roles, 'manageablePermissions' => self::MANAGEABLE_PERMISSIONS,
        ]);
    }

    public function update(Request $request, User $staff)
    {
        abort_if($staff->is($request->user()) || $staff->hasRole('Super Admin'), 403);
        $data = $request->validate([
            'role' => ['required', Rule::in($staff->hasRole('Staff') ? [...self::ROLES, 'Staff'] : self::ROLES)],
            'permission_overrides' => ['sometimes', 'array'],
            'permission_overrides.*' => ['required', Rule::in(self::MANAGEABLE_PERMISSIONS)],
        ]);
        DB::transaction(function () use ($request, $staff, $data): void {
            $staff->syncRoles([$data['role']]);
            $staff->syncPermissions($data['role'] === 'Admin' ? ($data['permission_overrides'] ?? []) : []);
            $staff->tokens()->delete();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $staff->id)->delete();
            }
            AccessAdministration::audit($request, 'staff.access_changed', $staff->id);
        });

        return back()->with('success', 'Staff access saved.');
    }
}
