<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Support\SchoolMembers;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A signed-in person may use a school only while they are an active member of it. Checked on
 * every request, so suspending a membership takes effect immediately, and a session or token
 * from another school's host never grants access here.
 */
final class EnsureSchoolMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user === null || SchoolMembers::isActiveMember($user)) {
            return $next($request);
        }

        if (! $request->expectsJson() && $request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        abort(403);
    }
}
