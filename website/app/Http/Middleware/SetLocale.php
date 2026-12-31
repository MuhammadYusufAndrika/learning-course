<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $choice = $request->is('api/*')
            ? null
            : ($request->user()->locale ?? $request->cookie('locale'));

        if (! in_array($choice, self::SUPPORTED, true)) {
            $choice = $request->headers->has('Accept-Language')
                ? $request->getPreferredLanguage(self::SUPPORTED)
                : config('app.locale');
        }

        App::setLocale($choice);

        return $next($request);
    }
}
