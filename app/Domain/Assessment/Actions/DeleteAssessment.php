<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentEvent;
use App\Domain\Assessment\Models\AssessmentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Only an assessment nothing has happened to: no marks, never submitted. */
final class DeleteAssessment
{
    public function __construct(private readonly AssessmentAccess $access) {}

    /**
     * @throws ValidationException
     */
    public function handle(Assessment $assessment): void
    {
        DB::transaction(function () use ($assessment): void {
            $locked = $this->access->assessments()->whereKey($assessment->id)->lockForUpdate()->firstOrFail();

            if ($locked->exam_id !== null) {
                throw ValidationException::withMessages(['status' => __('ui.assessments.errors.from_exam')]);
            }

            if (AssessmentResult::query()->where('assessment_id', $locked->id)->exists() || AssessmentEvent::query()->where('assessment_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['status' => __('ui.assessments.errors.in_use')]);
            }

            $locked->delete();
        });
    }
}
