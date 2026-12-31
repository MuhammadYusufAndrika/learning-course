<?php

namespace App\Modules\Administration\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya berlaku jika ADMIN_REQUIRE_2FA menyala. Selain itu tiap admin memilih sendiri di Pengaturan > Keamanan. */
class RequireAdminTwoFactor
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();

        return self::allows($user) ? $next($request) : redirect()->route('admin-access');
    }

    public static function allows(User $user): bool
    {
        return ! config()->boolean('identity.admin_requires_two_factor') || $user->hasEnabledTwoFactorAuthentication();
    }
}
