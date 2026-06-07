<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Mail\StaffInvitation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User|null $viewer */
        $viewer = $request->user();

        $users = User::query()
            ->with(['roles:id,name'])
            ->orderBy('name')
            ->get(['id', 'ulid', 'name', 'email', 'avatar_disk', 'avatar_path', 'is_active'])
            ->map(fn (User $u) => $this->serializeUser($u, $viewer))
            ->all();

        return Inertia::render('Staff/Index', [
            'users' => $users,
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Staff/Create', [
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt((string) Str::password(32)),
            'is_active' => true,
        ]);

        $user->syncRoles([$data['role']]);

        if (($data['send_invite'] ?? true)) {
            $this->dispatchInviteEmail($user, (string) ($request->user()?->name ?? 'A teammate'));
        }

        return redirect()->route('staff.show', $user)->with('success', 'Staff member added.');
    }

    public function show(User $user, Request $request): Response
    {
        /** @var User|null $viewer */
        $viewer = $request->user();
        $user->load(['roles:id,name']);

        return Inertia::render('Staff/Show', [
            'user' => $this->serializeUser($user, $viewer),
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function edit(User $user, Request $request): Response
    {
        /** @var User|null $viewer */
        $viewer = $request->user();
        $user->load(['roles:id,name']);

        return Inertia::render('Staff/Edit', [
            'user' => $this->serializeUser($user, $viewer),
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function update(UpdateStaffRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $user->syncRoles([$data['role']]);

        return redirect()->route('staff.show', $user)->with('success', 'Staff updated.');
    }

    public function destroy(User $user, Request $request): RedirectResponse
    {
        /** @var User|null $viewer */
        $viewer = $request->user();

        abort_if(
            $viewer === null || $viewer->getKey() === $user->getKey(),
            403,
            'You cannot remove yourself.',
        );

        if (! empty($user->avatar_path) && ! empty($user->avatar_disk)) {
            Storage::disk((string) $user->avatar_disk)->delete((string) $user->avatar_path);
        }

        $user->delete();

        return redirect()->route('staff.index')->with('success', 'Staff member removed.');
    }

    public function resendInvite(User $user, Request $request): RedirectResponse
    {
        $this->dispatchInviteEmail($user, (string) ($request->user()?->name ?? 'A teammate'));

        return back()->with('success', 'Invitation re-sent.');
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        /** @var User|null $viewer */
        $viewer = $request->user();

        abort_unless(
            $viewer !== null
                && $viewer->canImpersonate()
                && $viewer->getKey() !== $user->getKey()
                && $user->canBeImpersonated(),
            403,
            'You cannot impersonate this user.',
        );

        $viewer->impersonate($user);

        return redirect()->route('dashboard');
    }

    public function leaveImpersonation(Request $request): RedirectResponse
    {
        /** @var User|null $viewer */
        $viewer = $request->user();

        if ($viewer !== null && $viewer->isImpersonated()) {
            $viewer->leaveImpersonation();
        }

        return redirect()->route('staff.index');
    }

    private function dispatchInviteEmail(User $user, string $invitedBy): void
    {
        $token = Password::createToken($user);
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));

        // Drop the default ResetPassword notification, send our branded invite instead.
        $user->forceFill(['email_verified_at' => null])->save();
        Mail::to($user->email)->send(new StaffInvitation($user, $resetUrl, $invitedBy));
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    private function roleOptions(): array
    {
        $labels = [
            'super_admin' => 'Super admin',
            'admin' => 'Admin',
            'manager' => 'Manager',
            'agent' => 'Agent',
            'finance' => 'Finance',
            'fleet_ops' => 'Fleet ops',
            'stakeholder' => 'Stakeholder (read-only)',
        ];

        return collect(RolesAndPermissionsSeeder::ROLES)
            ->map(fn (string $r) => ['value' => $r, 'label' => $labels[$r] ?? $r])
            ->values()
            ->all();
    }

    /**
     * @return array<string,mixed>
     */
    private function serializeUser(User $u, ?User $viewer): array
    {
        return [
            'id' => $u->getKey(),
            'ulid' => $u->getAttribute('ulid'),
            'name' => $u->name,
            'email' => $u->email,
            'roles' => $u->roles->pluck('name')->all(),
            'is_active' => (bool) $u->is_active,
            'avatar_url' => $u->avatar_url,
            'initials' => $u->initials,
            'is_self' => $viewer !== null && $viewer->getKey() === $u->getKey(),
            'can_impersonate' => $viewer !== null
                && $viewer->canImpersonate()
                && $viewer->getKey() !== $u->getKey()
                && $u->canBeImpersonated(),
        ];
    }

    // Silence the ResetPassword notification's default mail by re-pointing it.
    public static function bootResetPasswordNotification(): void
    {
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return url(route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ], false));
        });
    }
}
