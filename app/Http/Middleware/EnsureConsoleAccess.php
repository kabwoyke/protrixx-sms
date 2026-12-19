<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Platform\Models\PlatformAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * On top of being signed in to the platform guard: the admin must not have been disabled since
 * signing in, and must have two-step verification. A disabled admin is signed out at the next
 * request, not at the end of the session.
 */
final class EnsureConsoleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('platform')->user();

        if (! $admin instanceof PlatformAdmin || $admin->isDisabled() || ! $admin->hasTwoFactor()) {
            Auth::guard('platform')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('console.login');
        }

        return $next($request);
    }
}
