<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentEvent;
use App\Domain\Assessment\Models\AssessmentResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Draft to submitted (the teacher), submitted to locked, and back to draft with a reason. Nobody
 * unlocks what they submitted themselves.
 */
final class ChangeAssessmentStatus
{
    public function __construct(private readonly AssessmentAccess $access) {}

    /** @throws ValidationException */
    public function submit(Assessment $assessment): void
    {
        $this->move($assessment, [AssessmentStatus::Draft], AssessmentStatus::Submitted, function (Assessment $locked): void {
            if (AssessmentResult::query()->where('assessment_id', $locked->id)->whereNotNull('conflict')->exists()) {
                $this->refuse('conflicts');
            }
            $locked->submitted_by_user_id = (string) Auth::id();
        });
    }

    /** @throws ValidationException */
    public function lock(Assessment $assessment): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $this->move($assessment, [AssessmentStatus::Submitted], AssessmentStatus::Locked);
    }

    /** @throws ValidationException */
    public function unlock(Assessment $assessment, string $reason): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $reason = trim($reason);
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'min:5', 'max:255']])->validate();

        $this->move($assessment, [AssessmentStatus::Submitted, AssessmentStatus::Locked], AssessmentStatus::Draft, function (Assessment $locked): void {
            if ($locked->submitted_by_user_id === Auth::id()) {
                $this->refuse('own_submission');
            }
        }, $reason);
    }

    /**
     * @param  list<AssessmentStatus>  $from
     * @param  (callable(Assessment): void)|null  $check
     */
    private function move(Assessment $assessment, array $from, AssessmentStatus $to, ?callable $check = null, ?string $reason = null): void
    {
        $id = $this->access->assessments()->whereKey($assessment->id)->firstOrFail()->id;

        DB::transaction(function () use ($id, $from, $to, $check, $reason): void {
            $locked = Assessment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                $this->refuse('wrong_status');
            }
            $check === null ? null : $check($locked);

            $locked->status = $to;
            $locked->save();

            AssessmentEvent::query()->create([
                'assessment_id' => $id,
                'action' => $to === AssessmentStatus::Draft ? 'unlocked' : $to->value,
                'reason' => $reason,
                'user_id' => Auth::id(),
            ]);
        });
    }

    /** @throws ValidationException */
    private function refuse(string $why): never
    {
        throw ValidationException::withMessages(['status' => __('ui.assessments.errors.'.$why)]);
    }
}
