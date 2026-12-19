<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Platform\Actions\ConsumeImpersonation;
use App\Domain\Platform\Actions\EndImpersonation;
use App\Domain\Platform\Models\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every school web request. If the session is a support session it is re-checked each
 * time (still open, not expired, still the same user) and the real admin is put into the request
 * context so every audit row names them. A session that no longer qualifies is ended on the spot.
 */
final class ApplyImpersonation
{
    public function __construct(private readonly EndImpersonation $end) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Never inherit an impersonator from anything but this request's own, verified session.
        Context::forget('impersonator_id');
        View::share('impersonation', null);

        $id = $request->hasSession() ? $request->session()->get(ConsumeImpersonation::SESSION_KEY) : null;

        if (! is_string($id)) {
            return $next($request);
        }

        $impersonation = Impersonation::query()->with(['admin', 'user'])->whereKey($id)->first();

        if ($impersonation === null || ! $impersonation->isActive() || Auth::guard('web')->id() !== $impersonation->user_id) {
            $this->end->handle($id, $impersonation !== null && $impersonation->ended_at === null && ! $impersonation->expires_at->isFuture() ? 'expiry' : 'invalid');

            return redirect()->route('login');
        }

        Context::add('impersonator_id', $impersonation->platform_admin_id);
        View::share('impersonation', $impersonation);

        return $next($request);
    }
}
