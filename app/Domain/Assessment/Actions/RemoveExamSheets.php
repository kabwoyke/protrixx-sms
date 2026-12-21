<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentEvent;
use App\Domain\Assessment\Models\AssessmentResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Deletes mark sheets nothing has happened to, and refuses the lot if any has marks or was ever
 * submitted. Callers authorise, and run it in a transaction.
 */
final class RemoveExamSheets
{
    /**
     * @param  Builder<Assessment>  $sheets
     *
     * @throws ValidationException
     */
    public function handle(Builder $sheets): void
    {
        $ids = (clone $sheets)->lockForUpdate()->pluck('id');

        if (AssessmentResult::query()->whereIn('assessment_id', $ids)->exists() || AssessmentEvent::query()->whereIn('assessment_id', $ids)->exists()) {
            throw ValidationException::withMessages(['exam' => __('ui.exams.errors.in_use')]);
        }

        Assessment::query()->whereIn('id', $ids)->get()->each->delete();
    }
}
