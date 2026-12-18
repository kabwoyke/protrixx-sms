<?php

declare(strict_types=1);

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every route needs permission middleware or an entry here with a reason.
 * Adding to this list is a reviewed decision, not a convenience.
 */
const PUBLIC_ROUTE_ALLOWLIST = [
    'home' => 'Public landing page.',
    'locale.update' => 'Language switch, sets a cookie only.',
    'scramble.docs.ui' => 'API docs (dev only): Scramble restricts access to the local environment by default.',
    'scramble.docs.document' => 'OpenAPI JSON (dev only): same restriction as the docs UI.',
    'api.v1.health' => 'Public liveness probe, returns only a status.',
    'storage.local' => 'Laravel local disk route (signed URLs only).',
    'storage.local.upload' => 'Laravel local disk upload route (signed URLs only).',
];

/** Internal routes registered by packages and the framework. */
const PUBLIC_ROUTE_PREFIXES = ['livewire-', 'livewire/', 'up', '_'];

it('has no route without permission middleware unless it is on the public allowlist', function (): void {
    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (LaravelRoute $route): bool => array_key_exists((string) $route->getName(), PUBLIC_ROUTE_ALLOWLIST))
        ->reject(fn (LaravelRoute $route): bool => collect(PUBLIC_ROUTE_PREFIXES)->contains(fn (string $prefix): bool => str_starts_with($route->uri(), $prefix)))
        ->reject(fn (LaravelRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && (str_starts_with($middleware, 'can:') || str_starts_with($middleware, 'permission:') || $middleware === 'auth' || str_starts_with($middleware, 'auth:'))))
        ->map(fn (LaravelRoute $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

it('keeps the allowlist free of stale entries', function (): void {
    $names = collect(Route::getRoutes()->getRoutes())->map(fn (LaravelRoute $route): ?string => $route->getName())->filter()->all();

    foreach (array_keys(PUBLIC_ROUTE_ALLOWLIST) as $name) {
        if (str_starts_with($name, 'storage.local')) {
            continue;
        }
        expect($names)->toContain($name);
    }
});
