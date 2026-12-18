<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * Versioned JSON API, served under /api (prefix set in bootstrap/app.php).
 * Unsafe endpoints used by offline clients and webhooks get idempotency-key middleware when they
 * are added (Phase 8). Errors use the shape in App\Http\Api\ApiExceptionRenderer.
 */
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', HealthController::class)->name('health');
});
