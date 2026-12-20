<?php

declare(strict_types=1);

namespace App\Domain\Classes;

use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;

/**
 * Where each class of one year goes in the next: up to the next level in the same stream, or out
 * of the school from the highest level it offers. CBC levels and the 8-4-4 forms are separate
 * ladders, so Grade 12 never "promotes" into Form 1.
 */
final class RolloverPlan
{
    /**
     * @return list<array{class: ClassGroup, next: Level|null, promoteTo: ClassGroup|null, repeatIn: ClassGroup|null}>
     */
    public function for(string $fromYearId, string $toYearId): array
    {
        $levels = Level::query()->orderBy('position')->get();
        $targets = ClassGroup::query()->where('academic_year_id', $toYearId)->get()
            ->keyBy(fn (ClassGroup $c): string => $c->level_id.'|'.$c->stream_id);

        $rows = [];
        $sources = ClassGroup::query()->with(['level', 'stream'])->where('academic_year_id', $fromYearId)->get()
            ->sortBy(fn (ClassGroup $c): string => sprintf('%05d%s', $c->level->position, $c->stream->name ?? ''));

        foreach ($sources as $class) {
            $next = $levels->first(fn (Level $l): bool => $l->position > $class->level->position
                && ($l->band === SyncLevels::LEGACY) === ($class->level->band === SyncLevels::LEGACY));

            $rows[] = [
                'class' => $class,
                'next' => $next,
                'promoteTo' => $next === null ? null : $targets->get($next->id.'|'.$class->stream_id),
                'repeatIn' => $targets->get($class->level_id.'|'.$class->stream_id),
            ];
        }

        return $rows;
    }
}
