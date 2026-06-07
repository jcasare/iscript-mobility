<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->get(['id', 'ulid', 'name', 'email'])
            ->map(function (User $u) use ($viewer) {
                return [
                    'id' => $u->getKey(),
                    'ulid' => $u->getAttribute('ulid'),
                    'name' => $u->name,
                    'email' => $u->email,
                    'roles' => $u->roles->pluck('name')->all(),
                    'is_self' => $viewer !== null && $viewer->getKey() === $u->getKey(),
                    'can_impersonate' => $viewer !== null
                        && $viewer->canImpersonate()
                        && $viewer->getKey() !== $u->getKey()
                        && $u->canBeImpersonated(),
                ];
            })
            ->all();

        return Inertia::render('Staff/Index', [
            'users' => $users,
        ]);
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
}
