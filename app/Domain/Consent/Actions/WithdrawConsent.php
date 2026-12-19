<?php

declare(strict_types=1);

namespace App\Domain\Consent\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Consent\Models\Consent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Closes a consent. The row stays as history; withdrawing twice keeps the first time. */
final class WithdrawConsent
{
    public function handle(Consent $consent): void
    {
        Gate::authorize(PermissionCatalogue::CONSENT_MANAGE);

        if ($consent->withdrawn_at === null) {
            $consent->fill(['withdrawn_at' => now(), 'withdrawn_by_user_id' => Auth::id()])->save();
        }
    }
}
