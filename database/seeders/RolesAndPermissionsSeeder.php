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
        'vehicles.view',
        'vehicles.manage',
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
            'leads.view', 'leads.create', 'leads.update_status',
            'vehicles.view', 'vehicles.manage',
            'staff.view', 'staff.manage',
            'bug_reports.view', 'bug_reports.manage',
        ],

        // Pipeline owner. Drives leads through the funnel. No staff
        // visibility (not needed to do the job) and no vehicle writes.
        'manager' => [
            'dashboard.view',
            'leads.view', 'leads.create', 'leads.update_status', 'leads.export',
            'vehicles.view',
        ],

        // Front-line intake. Creates leads and moves them early in the
        // funnel. No exports, no vehicle writes, no staff visibility.
        'agent' => [
            'dashboard.view',
            'leads.view', 'leads.create', 'leads.update_status',
            'vehicles.view',
        ],

        // Reads lead financial profile + price sheets, runs exports for
        // accounting reports. Strictly read-only on the operational side.
        'finance' => [
            'dashboard.view',
            'leads.view', 'leads.export',
            'vehicles.view',
        ],

        // Owns the physical fleet only. No lead visibility (PII is out
        // of scope for this role).
        'fleet_ops' => [
            'dashboard.view',
            'vehicles.view', 'vehicles.manage',
        ],

        // Executive / investor visibility. Pure read.
        'stakeholder' => [
            'dashboard.view',
            'leads.view',
            'vehicles.view',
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
