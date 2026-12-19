<?php

declare(strict_types=1);

use App\Http\Controllers\ConsoleLogoutController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureConsoleAccess;
use App\Livewire\Platform\Console\Audit;
use App\Livewire\Platform\Console\Dashboard;
use App\Livewire\Platform\Console\Login;
use App\Livewire\Platform\Console\Show;
use App\Livewire\Platform\Console\TwoFactor;
use App\Livewire\Platform\Home;
use Illuminate\Support\Facades\Route;

/* Central domain: marketing page and (later) the Protrixx console. */
Route::domain(config('protrixx.central_domain'))->group(function (): void {
    Route::livewire('/', Home::class)->name('home');

    // The Protrixx console: its own guard, mandatory two-step verification, central domain only.
    Route::prefix('console')->name('console.')->group(function (): void {
        Route::livewire('/login', Login::class)->name('login');
        Route::livewire('/two-factor', TwoFactor::class)->name('two-factor');

        Route::middleware(['auth:platform', EnsureConsoleAccess::class])->group(function (): void {
            Route::livewire('/', Dashboard::class)->name('dashboard');
            Route::livewire('/schools/{tenant}', Show::class)->name('schools.show');
            Route::livewire('/audit', Audit::class)->name('audit');
            Route::post('/logout', ConsoleLogoutController::class)->name('logout');
        });
    });
});

/* Any host: switching language only sets a cookie. */
Route::post('/locale', LocaleController::class)->name('locale.update');
