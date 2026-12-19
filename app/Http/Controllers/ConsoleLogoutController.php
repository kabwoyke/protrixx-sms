<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Platform\Services\ConsoleSignIn;
use Illuminate\Http\RedirectResponse;

class ConsoleLogoutController extends Controller
{
    public function __invoke(ConsoleSignIn $signIn): RedirectResponse
    {
        $signIn->signOut();

        return redirect()->route('console.login');
    }
}
