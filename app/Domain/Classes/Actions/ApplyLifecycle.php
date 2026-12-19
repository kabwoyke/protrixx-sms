<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\LifecycleResult;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Applies one lifecycle action to one or many learners, in one transaction, writing a history row
 * per learner under a shared batch id. A learner the action does not fit is skipped with a reason
 * and left untouched, so a whole class can be promoted in one go and the odd cases dealt with after.
 */
final class ApplyLifecycle
{
    public const MAX_LEARNERS = 500;

    public function __construct(private readonly VisibleLearners $visible) {}

    /**
     * @param  list<string>  $learnerIds
     *
     * @throws ValidationException
     */
    public function handle(LifecycleAction $action, array $learnerIds, ?string $targetClassId, string $effectiveOn, ?string $note = null): LifecycleResult
    {
        Gate::authorize(PermissionCatalogue::LIFECYCLE_MANAGE);

        Validator::make(
            ['learners' => $learnerIds, 'effective_on' => $effectiveOn, 'note' => $note],
            ['learners' => ['required', 'array', 'max:'.self::MAX_LEARNERS], 'effective_on' => ['required', 'date_format:Y-m-d'], 'note' => ['nullable', 'string', 'max:200']],
        )->validate();

        $target = null;
        if ($action->takesClass() && $targetClassId !== null && $targetClassId !== '') {
            $target = ClassGroup::query()->with(['level', 'academicYear'])->find($targetClassId);
        }
        if ($target === null && ($action->needsClass() || ($targetClassId !== null && $targetClassId !== '' && $action->takesClass()))) {
            throw ValidationException::withMessages(['target' => __('ui.lifecycle.choose_class')]);
        }

        $batchId = (string) Str::ulid();
        $on = CarbonImmutable::parse($effectiveOn);

        return DB::transaction(function () use ($action, $learnerIds, $target, $on, $note, $batchId): LifecycleResult {
            $learners = $this->visible->query()->whereKey($learnerIds)->lockForUpdate()->get();
            $done = 0;
            $skipped = [];

            foreach ($learners as $learner) {
                $reason = $this->apply($action, $learner, $target, $on, $note, $batchId);

                if ($reason === null) {
                    $done++;
                } else {
                    $skipped[$learner->id] = $reason;
                }
            }

            return new LifecycleResult($batchId, $done, $skipped);
        });
    }

    /** @return string|null why nothing was done */
    private function apply(LifecycleAction $action, Learner $learner, ?ClassGroup $target, CarbonImmutable $on, ?string $note, string $batchId): ?string
    {
        $current = Enrolment::query()->with(['classGroup.level', 'classGroup.academicYear'])
            ->where('learner_id', $learner->id)->where('status', 'active')
            ->get()->sortByDesc(fn (Enrolment $e): int => $e->classGroup->academicYear->year)->first();

        $returning = $action === LifecycleAction::TransferIn;
        if ($returning ? ! in_array($learner->status, ['transferred', 'withdrawn'], true) : $learner->status !== 'active') {
            return $returning ? 'not_away' : 'not_active';
        }

        $recorded = $action->value;
        $from = $current?->class_group_id;

        if ($action->leavingStatus() !== null) {
            foreach (Enrolment::query()->where('learner_id', $learner->id)->where('status', 'active')->get() as $enrolment) {
                $enrolment->fill(['status' => $action->leavingStatus(), 'ended_on' => $on->max($enrolment->started_on)])->save();
            }
            $learner->fill(['status' => $action->leavingStatus()])->save();
        } elseif ($action === LifecycleAction::Promote || $action === LifecycleAction::Repeat) {
            if ($current === null || $target === null) {
                return 'not_enrolled';
            }
            if ($target->academicYear->year <= $current->classGroup->academicYear->year) {
                return 'not_a_later_year';
            }
            if ($action === LifecycleAction::Promote && $target->level->position <= $current->classGroup->level->position) {
                return 'not_a_higher_level';
            }
            if ($action === LifecycleAction::Repeat && $target->level_id !== $current->classGroup->level_id) {
                return 'not_same_level';
            }
            if (Enrolment::query()->where('learner_id', $learner->id)->where('academic_year_id', $target->academic_year_id)->exists()) {
                return 'already_enrolled';
            }

            $current->fill(['status' => 'completed', 'ended_on' => $on->min($current->classGroup->academicYear->ends_on)->max($current->started_on)])->save();
            $this->place($learner, $target, $on);
        } else {
            if ($target !== null) {
                $existing = Enrolment::query()->where('learner_id', $learner->id)->where('academic_year_id', $target->academic_year_id)->first();

                if ($existing !== null && $existing->class_group_id === $target->id && $existing->status === 'active') {
                    return 'already_there';
                }
                if ($action === LifecycleAction::Enrol && $existing !== null) {
                    $recorded = LearnerStatusHistory::MOVED;
                    $from = $existing->class_group_id;
                }

                $this->place($learner, $target, $on, $existing);
            }
            if ($returning) {
                $learner->fill(['status' => 'active'])->save();
            }
        }

        LearnerStatusHistory::query()->create([
            'learner_id' => $learner->id,
            'action' => $recorded,
            'from_class_group_id' => $from,
            'to_class_group_id' => $target?->id,
            'effective_on' => $on,
            'note' => $note === '' ? null : $note,
            'batch_id' => $batchId,
            'recorded_by_user_id' => Auth::id(),
        ]);

        return null;
    }

    private function place(Learner $learner, ClassGroup $target, CarbonImmutable $on, ?Enrolment $existing = null): void
    {
        $enrolment = $existing ?? new Enrolment(['learner_id' => $learner->id, 'academic_year_id' => $target->academic_year_id]);
        $enrolment->fill([
            'class_group_id' => $target->id,
            'status' => 'active',
            'started_on' => $existing === null ? $on->max($target->academicYear->starts_on) : $existing->started_on,
            'ended_on' => null,
        ])->save();
    }
}
