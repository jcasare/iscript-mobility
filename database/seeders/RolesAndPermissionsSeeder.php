<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /** @var list<string> */
    public const ROLES = [
        'super_admin',
        'admin',
        'manager',
        'agent',
        'finance',
        'fleet_ops',
        'stakeholder',
    ];

    /**
     * Permission catalogue. Keep in sync with the role-permissions matrix
     * UI; new permissions must be granted to roles via the matrix once seeded.
     *
     * @var list<string>
     */
    public const PERMISSIONS = [
        'dashboard.view',
        'leads.view',
        'leads.create',
        'leads.update_status',
        'leads.export',
        'leads.convert',
        'vehicles.view',
        'vehicles.manage',
        'customers.view',
        'customers.manage',
        'drivers.view',
        'drivers.manage',
        'contracts.view',
        'contracts.manage',
        'payments.view',
        'payments.record',
        'sales.view',
        'sales.record',
        'staff.view',
        'staff.manage',
        'bug_reports.view',
        'bug_reports.manage',
        'roles.manage',
    ];

    /**
     * Default permissions per role, applied under the principle of least
     * privilege: each role gets only the permissions strictly required to
     * do its job. super_admin is intentionally absent — it bypasses every
     * check via Gate::before in AuthServiceProvider, and is also the only
     * holder of roles.manage and the impersonation capability (gated in
     * User::canImpersonate).
     *
     * Admin can edit the matrix at runtime; these defaults seed only when
     * a role has no permissions yet, so re-seeding is safe.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_ROLE_PERMISSIONS = [
        // Operational top. Manages staff, leads, vehicles, bug triage.
        // Does not get roles.manage (super_admin only) or leads.export
        // unless explicitly granted — admin uses reports through the app,
        // not raw bulk export.
        'admin' => [
            'dashboard.view',
            'leads.view', 'leads.create', 'leads.update_status', 'leads.convert',
            'vehicles.view', 'vehicles.manage',
            'customers.view', 'customers.manage',
            'drivers.view', 'drivers.manage',
            'contracts.view', 'contracts.manage',
            'payments.view', 'payments.record',
            'sales.view', 'sales.record',
            'staff.view', 'staff.manage',
            'bug_reports.view', 'bug_reports.manage',
        ],

        // Pipeline owner. Drives leads through the funnel + signs them
        // off into contracts. Reads customers/drivers/contracts but
        // doesn't record payments (that's finance's role).
        'manager' => [
            'dashboard.view',
            'leads.view', 'leads.create', 'leads.update_status', 'leads.export', 'leads.convert',
            'vehicles.view',
            'customers.view',
            'drivers.view',
            'contracts.view',
            'sales.view',
        ],

        // Front-line intake. Creates leads and moves them early in the
        // funnel. Sees customer + driver lookups to verify identity, no
        // contracts / payments.
        'agent' => [
            'dashboard.view',
            'leads.view', 'leads.create', 'leads.update_status',
            'vehicles.view',
            'customers.view',
            'drivers.view',
        ],

        // Accounting. Reads everything money-shaped + records payments.
        // No write access on operational data.
        'finance' => [
            'dashboard.view',
            'leads.view', 'leads.export',
            'vehicles.view',
            'customers.view',
            'contracts.view',
            'payments.view', 'payments.record',
            'sales.view',
        ],

        // Owns the physical fleet + the drivers tied to each vehicle.
        // No lead PII; sees contracts (read) to know who has which
        // vehicle so they can dispatch / service.
        'fleet_ops' => [
            'dashboard.view',
            'vehicles.view', 'vehicles.manage',
            'drivers.view',
            'contracts.view',
        ],

        // Executive / investor visibility. Pure read across the value chain.
        'stakeholder' => [
            'dashboard.view',
            'leads.view',
            'vehicles.view',
            'contracts.view',
            'payments.view',
            'sales.view',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLES as $roleName) {
            $role = Role::findOrCreate($roleName, 'web');

            if ($roleName === 'super_admin') {
                // super_admin bypasses checks via Gate::before — no sync needed.
                continue;
            }

            if ($role->permissions()->count() === 0) {
                $defaults = self::DEFAULT_ROLE_PERMISSIONS[$roleName] ?? [];
                $role->syncPermissions($defaults);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
