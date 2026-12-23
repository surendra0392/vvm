<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\AdminSession;
use App\Services\PublicContent\PublicSiteDataService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Keep all administrator routes (including auth/2FA) and contact thank-you out of SSR so private
     * props and lazy-split admin layouts never traverse the SSR worker or trigger hydration mismatches.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = [
        'contact/thank-you',
        'admin',
        'admin/*',
    ];

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        Inertia::flushShared();
        Inertia::encryptHistory($request->is('admin', 'admin/*'));
        $shared = parent::share($request);
        if (! $request->is('admin', 'admin/*')) {
            return $shared + [
                'publicSite' => fn (): array => app(PublicSiteDataService::class)->resolve($request),
            ];
        }

        return $shared + [
            'adminStatus' => fn () => $request->session()->get('admin_status'),
            'adminError' => fn () => $request->session()->get('admin_error'),
            'adminWarnings' => fn () => $request->session()->get('admin_warnings', []),
            'admin' => function () use ($request): ?array {
                $admin = $request->user('admin');
                if (! $request->attributes->has(AdminSession::class) || ! $admin instanceof Admin) {
                    return null;
                }

                return [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'roles' => $admin->securityEligible() ? $admin->roles()->pluck('slug')->all() : [],
                    'permissions' => $admin->permissionKeys(),
                    'requiredTwoFactor' => $admin->requiresTwoFactor(),
                    'confirmedTwoFactor' => $admin->hasConfirmedTwoFactor(),
                    'unreadNotifications' => $admin->securityEligible()
                        ? AdminNotification::query()->where('admin_id', $admin->id)->whereNull('read_at')->count()
                        : 0,
                ];
            },
        ];
    }
}
