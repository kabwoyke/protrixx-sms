<?php

declare(strict_types=1);

namespace App\Domain\Privacy\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Learners\Models\Learner;
use Illuminate\Support\Facades\Gate;

/**
 * Restricts or frees processing of a learner's data. While restricted, the record is kept and can
 * be seen by staff, but nothing that rests on consent is allowed and the learner is left out of
 * register exports and ID cards.
 */
final class SetProcessingRestriction
{
    public function handle(Learner $learner, bool $restricted): void
    {
        Gate::authorize(PermissionCatalogue::DSR_MANAGE);

        if (($learner->processing_restricted_at !== null) !== $restricted) {
            $learner->forceFill(['processing_restricted_at' => $restricted ? now() : null])->save();
        }
    }
}
