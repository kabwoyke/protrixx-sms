<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Platform\Actions\ConsumeImpersonation;
use App\Domain\Platform\Actions\EndImpersonation;
use App\Support\ConsoleUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    /** The one-time link from the console. A bad, used or late link looks the same as any missing page. */
    public function consume(string $token, ConsumeImpersonation $consume): RedirectResponse
    {
        abort_unless($consume->handle($token), 404);

        return redirect()->route('tenant.home');
    }

    public function exit(Request $request, EndImpersonation $end): RedirectResponse
    {
        $id = $request->session()->get(ConsumeImpersonation::SESSION_KEY);
        abort_unless(is_string($id), 404);

        $end->handle($id, 'exit');

        return redirect()->away(ConsoleUrl::for($request));
    }
}
