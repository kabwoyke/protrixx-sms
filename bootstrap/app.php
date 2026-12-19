<?php

declare(strict_types=1);

use App\Http\Api\ApiExceptionRenderer;
use App\Http\Middleware\ApplyImpersonation;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/tenant.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
        $middleware->prepend(AssignRequestId::class);
        // The school must be known before route-model binding runs scoped queries.
        $middleware->web(prepend: [ResolveTenant::class], append: [ApplyImpersonation::class, SetLocale::class]);
        // API clients call https://{school}.{domain}/api/v1/..., so tokens are looked up inside the school.
        $middleware->api(prepend: [ResolveTenant::class]);
        // ...and before authentication, because token and session lookups are tenant-scoped too.
        // Guests are sent to their school's sign-in page; signed-in people to the school home.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('console.*') ? route('console.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->routeIs('console.*') ? route('console.dashboard') : route('tenant.home'));
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ResolveTenant::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ApiExceptionRenderer);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
