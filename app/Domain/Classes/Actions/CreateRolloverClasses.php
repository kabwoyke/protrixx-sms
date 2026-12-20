<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\RolloverPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Creates the next year's classes a rollover needs and does not yet have: the same levels and
 * streams as this year (for new intake and repeaters) and the level above each. Class teachers are
 * left for the school to assign.
 */
final class CreateRolloverClasses
{
    public function __construct(private readonly RolloverPlan $plan, private readonly SaveClassGroup $save) {}

    /** @return int how many classes were created */
    public function handle(string $fromYearId, string $toYearId): int
    {
        Gate::authorize(PermissionCatalogue::CLASSES_MANAGE);

        return DB::transaction(function () use ($fromYearId, $toYearId): int {
            $wanted = [];
            foreach ($this->plan->for($fromYearId, $toYearId) as $row) {
                if ($row['repeatIn'] === null) {
                    $wanted[$row['class']->level_id.'|'.$row['class']->stream_id] = [$row['class']->level_id, $row['class']->stream_id];
                }
                if ($row['next'] !== null && $row['promoteTo'] === null) {
                    $wanted[$row['next']->id.'|'.$row['class']->stream_id] = [$row['next']->id, $row['class']->stream_id];
                }
            }

            foreach ($wanted as [$levelId, $streamId]) {
                $this->save->handle($toYearId, $levelId, $streamId, null);
            }

            return count($wanted);
        });
    }
}
