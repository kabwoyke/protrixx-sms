<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Models\Learner;

/** Which kind of subject choice a learner makes now, from the class they are in. */
final class SelectionBand
{
    /** Levels whose learners choose: senior school, and Forms 3 and 4 of 8-4-4. */
    private const LEGACY_CHOOSING = ['form_3', 'form_4'];

    public function for(Learner $learner): ?string
    {
        $level = Enrolment::query()->with('classGroup.level')->where('learner_id', $learner->id)->where('status', 'active')
            ->latest('started_on')->latest('id')->first()?->classGroup->level;

        return match (true) {
            $level?->band === 'senior' => 'senior',
            $level !== null && in_array($level->code, self::LEGACY_CHOOSING, true) => 'legacy',
            default => null,
        };
    }
}
