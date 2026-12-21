<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Models\AssessmentResult;

/**
 * A result as the mark grid sees it.
 *
 * @phpstan-type Entry array{learner_id: string, score: string|null, percent: string|null, level: string|null, points: string|null, absent: bool, exempt: bool, revision: int, conflict: array{score: string|null, level: string|null, absent: bool, exempt?: bool}|null}
 */
final class EntryView
{
    /** @return Entry */
    public static function of(AssessmentResult $result): array
    {
        return [
            'learner_id' => $result->learner_id,
            'score' => $result->score,
            'percent' => $result->percent,
            'level' => $result->level,
            'points' => $result->points,
            'absent' => $result->is_absent,
            'exempt' => $result->is_exempt,
            'revision' => $result->revision,
            'conflict' => $result->conflict,
        ];
    }
}
