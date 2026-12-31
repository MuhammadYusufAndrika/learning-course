<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Notification\Contracts\Inbox;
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
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'institute' => config('institute.contact'),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->public_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                ],
                'permissions' => $user?->permissionCodes() ?? [],
            ],
            'unreadNotifications' => fn () => $user === null ? 0 : app(Inbox::class)->unread($user),
            'locale' => app()->getLocale(),
            'requiresConsent' => RegisterUser::requiresConsent(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
