<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the interface language: locale cookie, then Accept-Language, then the app default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $supported */
        $supported = array_keys((array) config('protrixx.locales'));

        $cookie = $request->cookie((string) config('protrixx.locale_cookie'));
        $locale = is_string($cookie) && in_array($cookie, $supported, true)
            ? $cookie
            : $request->getPreferredLanguage($supported);

        app()->setLocale($locale ?? (string) config('app.locale'));

        return $next($request);
    }
}
