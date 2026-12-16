<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ([
            'dashboard.view', 'users.view', 'users.create', 'users.update', 'jobs.view',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete',
            'tools.view', 'tools.create', 'tools.update', 'tools.delete',
            'reports.view', 'revenue.view', 'billing.manage', 'advertisements.manage',
        ] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $admin = Role::findOrCreate('Admin', 'web');
        $permissions = $admin->permissions->reject(fn (Permission $permission) => in_array($permission->name, ['settings.manage', 'roles.manage'], true));
        User::role($admin)->eachById(fn (User $user) => $user->givePermissionTo($permissions, 'revenue.view', 'billing.manage'));

        $admin->syncPermissions(['dashboard.view']);
        Role::findOrCreate('Super Admin', 'web')->givePermissionTo('revenue.view', 'billing.manage', 'reports.view');
        Role::findOrCreate('Support', 'web')->givePermissionTo('dashboard.view', 'users.view', 'jobs.view');
        Role::findOrCreate('Finance Manager', 'web')->givePermissionTo('revenue.view', 'billing.manage');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve staff assignments and permissions after a code rollback.
    }
};
