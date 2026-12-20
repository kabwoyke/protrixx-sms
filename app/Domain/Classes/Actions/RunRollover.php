<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\RolloverPlan;
use App\Domain\Imports\HeavyRequest;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Moves a whole school into the next year in one transaction: every active learner in the old
 * year's classes is promoted or, from the top level, graduated, except those marked to repeat or to
 * be left alone. Running it again does nothing to learners already moved, because it only looks at
 * enrolments that are still active in the old year.
 */
final class RunRollover
{
    public const REPEAT = 'repeat';

    public const SKIP = 'skip';

    public function __construct(private readonly RolloverPlan $plan, private readonly ApplyLifecycle $lifecycle) {}

    /**
     * @param  array<string, string>  $exceptions  learner id => repeat or skip
     * @return array{promoted: int, repeated: int, graduated: int, skipped: int}
     *
     * @throws ValidationException
     */
    public function handle(string $fromYearId, string $toYearId, string $effectiveOn, array $exceptions = []): array
    {
        Gate::authorize(PermissionCatalogue::LIFECYCLE_MANAGE);

        $from = AcademicYear::query()->findOrFail($fromYearId);
        $to = AcademicYear::query()->findOrFail($toYearId);
        if ($to->year <= $from->year) {
            throw ValidationException::withMessages(['to' => __('ui.rollover.later_year')]);
        }
        HeavyRequest::allow();

        return DB::transaction(function () use ($from, $to, $effectiveOn, $exceptions): array {
            $done = ['promoted' => 0, 'repeated' => 0, 'graduated' => 0, 'skipped' => 0];

            foreach ($this->plan->for($from->id, $to->id) as $row) {
                $learners = Enrolment::query()->where('class_group_id', $row['class']->id)->where('status', 'active')->pluck('learner_id');
                $repeating = $learners->filter(fn (string $id): bool => ($exceptions[$id] ?? '') === self::REPEAT)->values();
                $moving = $learners->reject(fn (string $id): bool => in_array($exceptions[$id] ?? '', [self::REPEAT, self::SKIP], true))->values();
                $done['skipped'] += $learners->count() - $repeating->count() - $moving->count();

                if (($moving->isNotEmpty() && $row['next'] !== null && $row['promoteTo'] === null) || ($repeating->isNotEmpty() && $row['repeatIn'] === null)) {
                    throw ValidationException::withMessages(['classes' => __('ui.rollover.missing_classes')]);
                }

                [$action, $key, $target] = $row['next'] === null
                    ? [LifecycleAction::Graduate, 'graduated', null]
                    : [LifecycleAction::Promote, 'promoted', $row['promoteTo']?->id];

                foreach ([[$moving, $action, $key, $target], [$repeating, LifecycleAction::Repeat, 'repeated', $row['repeatIn']?->id]] as [$ids, $act, $count, $classId]) {
                    foreach ($ids->chunk(ApplyLifecycle::MAX_LEARNERS) as $chunk) {
                        $result = $this->lifecycle->handle($act, array_values($chunk->all()), $classId, $effectiveOn);
                        $done[$count] += $result->done;
                        $done['skipped'] += count($result->skipped);
                    }
                }
            }

            return $done;
        });
    }
}
