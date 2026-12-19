<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Middleware\EnsureSchoolMember;
use Illuminate\Support\Facades\Route;

/*
 * Versioned JSON API, served under /api (prefix set in bootstrap/app.php).
 * Unsafe endpoints used by offline clients and webhooks get idempotency-key middleware when they
 * are added (Phase 8). Errors use the shape in App\Http\Api\ApiExceptionRenderer.
 *
 * School endpoints are called on the school's own host (https://{school}.{domain}/api/v1/...):
 * the host decides the school, and a token only works on the school that issued it.
 */
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', HealthController::class)->name('health');

    Route::post('auth/token', [AuthTokenController::class, 'store'])->name('auth.token.store');

    Route::middleware(['auth:sanctum', EnsureSchoolMember::class])->group(function (): void {
        Route::delete('auth/token', [AuthTokenController::class, 'destroy'])->name('auth.token.destroy');
    });
});
