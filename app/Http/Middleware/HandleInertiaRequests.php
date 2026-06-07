<?php

namespace App\Http\Middleware;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        /** @var User|null $current */
        $current = $request->user();
        $impersonatorId = session()->get((string) config('laravel-impersonate.session_key', 'impersonated_by'));
        $impersonator = is_numeric($impersonatorId) ? User::find((int) $impersonatorId) : null;

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $current ? array_merge($current->only(['id', 'name', 'email']), [
                    'ulid' => $current->getAttribute('ulid'),
                    'roles' => $current->getRoleNames()->all(),
                    'permissions' => $current->hasRole('super_admin')
                        ? RolesAndPermissionsSeeder::PERMISSIONS
                        : $current->getAllPermissions()->pluck('name')->all(),
                    'avatar_url' => $current->avatar_url,
                    'initials' => $current->initials,
                ]) : null,
            ],
            'impersonation' => [
                'active' => $current !== null && $impersonator !== null,
                'impersonator' => $impersonator?->only(['id', 'name', 'email']),
            ],
            'branding' => [
                'name' => config('branding.name'),
                'legal_name' => config('branding.legal_name'),
                'support_email' => config('branding.support_email'),
                'support_phone' => config('branding.support_phone'),
                'support_phone_alt' => config('branding.support_phone_alt'),
                'address' => config('branding.address'),
                'default_currency' => config('branding.default_currency'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
