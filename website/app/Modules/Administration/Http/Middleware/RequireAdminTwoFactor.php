<?php

namespace App\Modules\Administration\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminTwoFactor
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => __('Turn on two-factor authentication to open the admin area.'),
        ]);

        return redirect()->route('security.edit');
    }
}
