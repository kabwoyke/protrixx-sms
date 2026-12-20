<?php

declare(strict_types=1);

namespace App\Domain\Consent\Actions;

use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Learners\Models\Learner;

/**
 * The one question every display, export and message asks before using a learner's data for a
 * consented purpose. Read from the database each time, so a withdrawal applies at once.
 */
final class HasConsent
{
    public function handle(Learner $learner, ConsentPurpose $purpose): bool
    {
        // A processing restriction overrides any consent on file, for every purpose.
        if (Learner::query()->whereKey($learner->id)->whereNotNull('processing_restricted_at')->exists()) {
            return false;
        }

        return Consent::query()->where('learner_id', $learner->id)->where('purpose', $purpose)->whereNull('withdrawn_at')->exists();
    }
}
