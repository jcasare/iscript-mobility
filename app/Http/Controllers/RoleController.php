<?php

namespace App\Http\Controllers;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'label' => self::labelFor($r->name),
                'permissions' => $r->permissions->pluck('name')->all(),
                'users_count' => $r->users_count,
                'is_super_admin' => $r->name === 'super_admin',
            ])
            ->values()
            ->all();

        return Inertia::render('Staff/Roles', [
            'roles' => $roles,
            'permissions' => $this->permissionGroups(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'super_admin', 422, 'Super admin permissions are not editable.');

        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(RolesAndPermissionsSeeder::PERMISSIONS)],
        ]);

        $role->syncPermissions($data['permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Updated {$role->name} permissions.");
    }

    /**
     * Group permissions by resource for a readable two-column UI.
     *
     * @return array<int, array{group:string, label:string, description:string, items:list<array{value:string,label:string,description:string}>}>
     */
    private function permissionGroups(): array
    {
        return [
            [
                'group' => 'dashboard',
                'label' => 'Dashboard',
                'description' => 'Overview metrics, sparklines, recent activity.',
                'items' => [
                    ['value' => 'dashboard.view', 'label' => 'View dashboard', 'description' => 'See aggregate stats and recent activity.'],
                ],
            ],
            [
                'group' => 'leads',
                'label' => 'Leads',
                'description' => 'CRM pipeline. Contains PII (phone, email, signature).',
                'items' => [
                    ['value' => 'leads.view', 'label' => 'View leads', 'description' => 'See the leads list and individual lead details.'],
                    ['value' => 'leads.create', 'label' => 'Create leads', 'description' => 'Add new leads from the internal form.'],
                    ['value' => 'leads.update_status', 'label' => 'Move leads through pipeline', 'description' => 'Change a lead\'s status with an audit entry.'],
                    ['value' => 'leads.export', 'label' => 'Export leads', 'description' => 'Bulk CSV export for reporting.'],
                    ['value' => 'leads.convert', 'label' => 'Convert leads', 'description' => 'Assign a vehicle, run the conversion pipeline, set the contract terms.'],
                ],
            ],
            [
                'group' => 'vehicles',
                'label' => 'Inventory',
                'description' => 'Physical vehicle catalogue, pricing, photos.',
                'items' => [
                    ['value' => 'vehicles.view', 'label' => 'View inventory', 'description' => 'See the internal vehicle list and detail pages.'],
                    ['value' => 'vehicles.manage', 'label' => 'Manage inventory', 'description' => 'Add, edit, duplicate, delete vehicles and their photos.'],
                ],
            ],
            [
                'group' => 'customers',
                'label' => 'Customers',
                'description' => 'Buyers, drivers, fleet partners. Identity + contact details.',
                'items' => [
                    ['value' => 'customers.view', 'label' => 'View customers', 'description' => 'See customer profiles and their linked contracts.'],
                    ['value' => 'customers.manage', 'label' => 'Manage customers', 'description' => 'Edit or merge customer records.'],
                ],
            ],
            [
                'group' => 'drivers',
                'label' => 'Drivers',
                'description' => 'Work & Pay driver roster and KYC.',
                'items' => [
                    ['value' => 'drivers.view', 'label' => 'View drivers', 'description' => 'See active drivers and their assigned vehicles.'],
                    ['value' => 'drivers.manage', 'label' => 'Manage drivers', 'description' => 'Edit driver details, status, emergency contacts.'],
                ],
            ],
            [
                'group' => 'contracts',
                'label' => 'Contracts',
                'description' => 'Work & Pay agreements, payment schedules, terms.',
                'items' => [
                    ['value' => 'contracts.view', 'label' => 'View contracts', 'description' => 'Browse contracts and inspect payment schedules.'],
                    ['value' => 'contracts.manage', 'label' => 'Manage contracts', 'description' => 'Edit terms, defaults, cancel agreements.'],
                ],
            ],
            [
                'group' => 'payments',
                'label' => 'Payments',
                'description' => 'Money in. Touched by finance.',
                'items' => [
                    ['value' => 'payments.view', 'label' => 'View payments', 'description' => 'See the payment ledger across contracts.'],
                    ['value' => 'payments.record', 'label' => 'Record payments', 'description' => 'Log installments, downpayment top-ups, ad-hoc payments.'],
                ],
            ],
            [
                'group' => 'sales',
                'label' => 'Outright sales',
                'description' => 'One-shot vehicle sales (not Work & Pay).',
                'items' => [
                    ['value' => 'sales.view', 'label' => 'View sales', 'description' => 'See the outright-sale register.'],
                    ['value' => 'sales.record', 'label' => 'Record sales', 'description' => 'Close a sale and mark a vehicle as sold.'],
                ],
            ],
            [
                'group' => 'staff',
                'label' => 'Staff',
                'description' => 'Internal users and their access.',
                'items' => [
                    ['value' => 'staff.view', 'label' => 'View staff list', 'description' => 'See team members and their roles.'],
                    ['value' => 'staff.manage', 'label' => 'Manage staff', 'description' => 'Invite, edit, deactivate, remove staff.'],
                ],
            ],
            [
                'group' => 'bug_reports',
                'label' => 'Bug reports',
                'description' => 'Quality + support triage queue.',
                'items' => [
                    ['value' => 'bug_reports.view', 'label' => 'View bug queue', 'description' => 'See all reports filed from the in-app reporter.'],
                    ['value' => 'bug_reports.manage', 'label' => 'Triage bug reports', 'description' => 'Change status, add triage notes, view screenshots.'],
                ],
            ],
            [
                'group' => 'roles',
                'label' => 'Roles & permissions',
                'description' => 'This page. Locked to super admin in practice.',
                'items' => [
                    ['value' => 'roles.manage', 'label' => 'Manage roles', 'description' => 'Toggle which permissions each role gets.'],
                ],
            ],
        ];
    }

    public static function labelFor(string $name): string
    {
        return match ($name) {
            'super_admin' => 'Super admin',
            'admin' => 'Admin',
            'manager' => 'Manager',
            'agent' => 'Agent',
            'finance' => 'Finance',
            'fleet_ops' => 'Fleet ops',
            'stakeholder' => 'Stakeholder',
            default => $name,
        };
    }
}
