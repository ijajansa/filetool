<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',

            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'roles.view',
            'roles.manage',

            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',

            'tools.view',
            'tools.create',
            'tools.update',
            'tools.delete',
            'tools.toggle',

            'jobs.view',
            'jobs.manage',

            'files.view',
            'files.delete',

            'settings.view',
            'settings.manage',

            'advertisements.view',
            'advertisements.manage',

            'reports.view',
            'revenue.view',
            'billing.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = [
            'Super Admin',
            'Admin',
            'Staff',
            'Support',
            'Finance Manager',
            'Customer',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        // Super Admin gets every permission.
        $superAdmin = Role::findByName('Super Admin', 'web');
        $superAdmin->syncPermissions(
            Permission::where('guard_name', 'web')->get()
        );

        // Super Admin grants individual management permissions to Admin accounts.
        Role::findByName('Admin', 'web')->syncPermissions(['dashboard.view']);
        Role::findByName('Support', 'web')->syncPermissions(['dashboard.view', 'users.view', 'jobs.view']);
        Role::findByName('Finance Manager', 'web')->syncPermissions(['revenue.view', 'billing.manage']);

        // Staff permissions.
        $staff = Role::findByName('Staff', 'web');

        $staff->syncPermissions([
            'dashboard.view',
            'users.view',
            'categories.view',
            'tools.view',
            'jobs.view',
            'files.view',
            'reports.view',
        ]);

        // Customer has no administrative permissions.
        $customer = Role::findByName('Customer', 'web');
        $customer->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
