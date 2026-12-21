<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Models\Assessment;

/**
 * Turns what was typed into what is stored, with the assessment's pinned scheme. The server's
 * answer is the only one that counts: nothing a device computed is read.
 */
final class EntryGrader
{
    public function __construct(private readonly GradingEvaluator $evaluator) {}

    /**
     * @return array{score: string|null, percent: string|null, level: string|null, points: string|null, is_absent: bool, is_exempt: bool}|string
     *                                                                                                                                           the values, or why they are refused
     */
    public function grade(Assessment $assessment, ?string $score, ?string $level, bool $absent, bool $exempt = false): array|string
    {
        $values = ['score' => null, 'percent' => null, 'level' => null, 'points' => null, 'is_absent' => $absent, 'is_exempt' => $exempt];

        if ($exempt) {
            return $score === null && $level === null && ! $absent ? $values : 'exempt_with_value';
        }

        if ($absent) {
            return $score === null && $level === null ? $values : 'absent_with_value';
        }

        // An assessment marked out of a total takes marks; the others take levels.
        if ($assessment->out_of === null ? $score !== null : $level !== null) {
            return 'wrong_kind';
        }

        if ($score === null && $level === null) {
            return $values;
        }

        $definition = $assessment->scheme->definition;
        $result = $assessment->out_of === null
            ? $this->evaluator->level($definition, $level)
            : $this->evaluator->outOf($definition, $score, $assessment->out_of);

        if ($result['status'] !== 'graded') {
            return $result['code'] ?? 'invalid_score';
        }

        return [
            'score' => $score,
            'percent' => $result['rounded'] ?? null,
            'level' => $result['band'],
            'points' => $result['points'],
            'is_absent' => false,
            'is_exempt' => false,
        ];
    }
}
