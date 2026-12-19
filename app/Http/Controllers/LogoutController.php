<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Actions\ConsumeImpersonation;
use App\Domain\Platform\Actions\EndImpersonation;
use App\Support\ConsoleUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    /** Ends this device's session. Other devices stay signed in (see the devices page). */
    public function __invoke(Request $request, RecordAudit $audit, EndImpersonation $end): RedirectResponse
    {
        // Signing out of a support session ends it, so it can never be left half-open.
        $impersonationId = $request->session()->get(ConsumeImpersonation::SESSION_KEY);

        if (is_string($impersonationId)) {
            $end->handle($impersonationId, 'exit');

            return redirect()->away(ConsoleUrl::for($request));
        }

        $audit->handle('auth.logout');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
