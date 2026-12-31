<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Support\Api\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Berlaku untuk semua cara masuk, termasuk passkey, dan mencatat aktivitas terakhir. */
class EnsureAccountIsActive
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->isActive()) {
            $message = __('Your account is suspended. Contact support.');

            if ($request->is('api/*')) {
                throw new ApiException('account_suspended', 403, $message);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        if ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(5))) {
            $user->newQuery()->whereKey($user->getKey())->toBase()->update(['last_active_at' => now()]);
        }

        return $next($request);
    }
}
