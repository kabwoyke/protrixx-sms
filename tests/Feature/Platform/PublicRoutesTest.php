<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureConsoleAccess;
use App\Http\Middleware\EnsureSchoolMember;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every route needs permission middleware or an entry here with a reason.
 * Adding to this list is a reviewed decision, not a convenience.
 */
const PUBLIC_ROUTE_ALLOWLIST = [
    'home' => 'Public landing page.',
    'locale.update' => 'Language switch, sets a cookie only.',
    'login' => 'Sign-in page of a school (guests only).',
    'password.request' => 'Forgot-password page: answers identically whether or not the account exists.',
    'password.reset' => 'Landing page of the emailed reset link; needs a valid single-use token.',
    'api.v1.auth.token.store' => 'Token sign-in: it is the credential check itself, throttled and locked out.',
    'scramble.docs.ui' => 'API docs (dev only): Scramble restricts access to the local environment by default.',
    'scramble.docs.document' => 'OpenAPI JSON (dev only): same restriction as the docs UI.',
    'api.v1.health' => 'Public liveness probe, returns only a status.',
    'console.login' => 'Console sign-in, stage one: the password check itself, throttled and locked out.',
    'console.two-factor' => 'Console sign-in, stage two: reachable only with a password-verified pending session, throttled.',
    'impersonation.consume' => 'One-time support link: token-gated, single use, two-minute window, rate limited.',
    'storage.local' => 'Laravel local disk route (signed URLs only).',
    'storage.local.upload' => 'Laravel local disk upload route (signed URLs only).',
];

/**
 * Routes any signed-in member of the school may use, with no specific ability. Listing one is a
 * reviewed decision: everything else needs an ability (permission: or can: middleware).
 */
const SIGNED_IN_ALLOWLIST = [
    'tenant.home' => 'The school home: shows the dashboards the person\'s abilities allow, nothing more.',
    'account.devices' => 'A person manages their own devices; the page only ever reads their own sessions.',
    'account.security' => 'A person manages their own password and two-step verification.',
    'school.logo' => 'Serves only the current school\'s own logo, to its members.',
    'logout' => 'Ends the caller\'s own session.',
    'impersonation.exit' => 'Ends the caller\'s own support session.',
    'api.v1.auth.token.destroy' => 'Revokes the caller\'s own token.',
];

/**
 * Console pages: every one needs the platform guard AND the console-access check (admin still
 * enabled and enrolled in two-step verification).
 */
const CONSOLE_ROUTES = ['console.dashboard', 'console.schools.show', 'console.audit', 'console.logout'];

/** Internal routes registered by packages and the framework. */
const PUBLIC_ROUTE_PREFIXES = ['livewire-', 'livewire/', 'up', '_'];

it('has no route without permission middleware unless it is on the public allowlist', function (): void {
    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (LaravelRoute $route): bool => array_key_exists((string) $route->getName(), PUBLIC_ROUTE_ALLOWLIST))
        ->reject(fn (LaravelRoute $route): bool => collect(PUBLIC_ROUTE_PREFIXES)->contains(fn (string $prefix): bool => str_starts_with($route->uri(), $prefix)))
        ->reject(fn (LaravelRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && (str_starts_with($middleware, 'can:') || str_starts_with($middleware, 'permission:') || str_starts_with($middleware, 'role:') || str_starts_with($middleware, 'role_or_permission:'))))
        ->reject(fn (LaravelRoute $route): bool => array_key_exists((string) $route->getName(), SIGNED_IN_ALLOWLIST)
            && collect($route->gatherMiddleware())->contains(fn (mixed $m): bool => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:'))))
        ->reject(fn (LaravelRoute $route): bool => in_array($route->getName(), CONSOLE_ROUTES, true)
            && in_array('auth:platform', $route->gatherMiddleware(), true)
            && in_array(EnsureConsoleAccess::class, $route->gatherMiddleware(), true))
        ->map(fn (LaravelRoute $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

it('keeps the allowlist free of stale entries', function (): void {
    $names = collect(Route::getRoutes()->getRoutes())->map(fn (LaravelRoute $route): ?string => $route->getName())->filter()->all();

    foreach (array_keys(PUBLIC_ROUTE_ALLOWLIST + SIGNED_IN_ALLOWLIST) as $name) {
        if (str_starts_with($name, 'storage.local')) {
            continue;
        }
        expect($names)->toContain($name);
    }
});

it('never lists a route as signed-in-only if it is also on the public list', function (): void {
    expect(array_intersect_key(PUBLIC_ROUTE_ALLOWLIST, SIGNED_IN_ALLOWLIST))->toBe([]);
});

it('keeps every signed-in-only route behind the school membership check', function (): void {
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn (LaravelRoute $route): bool => array_key_exists((string) $route->getName(), SIGNED_IN_ALLOWLIST));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($route->gatherMiddleware())->toContain(EnsureSchoolMember::class);
    }
});
