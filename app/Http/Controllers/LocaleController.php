<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('protrixx.locales')))],
        ]);

        Cookie::queue((string) config('protrixx.locale_cookie'), $validated['locale'], 60 * 24 * 365);

        return redirect()->back(fallback: '/');
    }
}
