<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'society.view',
            'society.update',
            'flats.view',
            'flats.manage',
            'residents.manage',
            'billing.view',
            'billing.manage',
            'payments.verify',
            'finance.view',
            'finance.manage',
            'work_requests.view_all',
            'work_requests.create',
            'work_requests.assign',
            'work_requests.update_assigned',
            'emergencies.trigger',
            'emergencies.manage',
            'water.view',
            'water.manage',
            'meters.view',
            'meters.manage',
            'rentals.view',
            'rentals.manage',
            'notices.view',
            'notices.manage',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('Society Admin', 'web');
        $admin->syncPermissions($permissions);

        $treasurer = Role::findOrCreate('Treasurer', 'web');
        $treasurer->syncPermissions([
            'society.view',
            'flats.view',
            'billing.view',
            'billing.manage',
            'payments.verify',
            'finance.view',
            'finance.manage',
            'notices.view',
        ]);

        $staff = Role::findOrCreate('Maintenance Staff', 'web');
        $staff->syncPermissions([
            'flats.view',
            'work_requests.view_all',
            'work_requests.update_assigned',
            'emergencies.trigger',
            'emergencies.manage',
            'water.view',
            'water.manage',
            'meters.view',
            'meters.manage',
            'notices.view',
        ]);

        $owner = Role::findOrCreate('Owner', 'web');
        $owner->syncPermissions([
            'work_requests.create',
            'emergencies.trigger',
            'water.view',
            'rentals.view',
            'notices.view',
        ]);

        $tenant = Role::findOrCreate('Tenant', 'web');
        $tenant->syncPermissions([
            'work_requests.create',
            'emergencies.trigger',
            'water.view',
            'notices.view',
        ]);
    }
}
