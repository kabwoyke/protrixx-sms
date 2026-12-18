<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

/**
 * Authoritative band evaluator. Pure: no Eloquent, no I/O, no facades. The TypeScript twin in
 * resources/js/lib/grading is advisory; when they disagree, this class is right.
 *
 * Phase 0 scope: banding only. Aggregation and weighting arrive in Phase 4A.
 */
final class GradingEvaluator
{
    public function __construct(private readonly SchemeValidator $validator = new SchemeValidator) {}

    /**
     * @param  array<mixed>  $scheme  decoded scheme JSON
     * @param  mixed  $score  exact decimal string, or null when no mark was recorded
     * @return array{status: 'graded', band: string, points: string, rounded: string}|array{status: 'absent'}|array{status: 'error', code: string}
     */
    public function evaluate(array $scheme, mixed $score): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return ['status' => 'error', 'code' => 'invalid_scheme'];
        }

        if ($score === null) {
            return ['status' => 'absent'];
        }

        $scaled = ScaledDecimal::parse($score);
        if ($scaled === null) {
            return ['status' => 'error', 'code' => 'invalid_score'];
        }

        /** @var array{min: string, max: string} $scale */
        $scale = $scheme['scale'];
        /** @var array{mode: string, decimals: int} $rounding */
        $rounding = $scheme['rounding'];

        $rounded = ScaledDecimal::round($scaled, $rounding['mode'], $rounding['decimals']);

        if ($rounded < (int) ScaledDecimal::parse($scale['min']) || $rounded > (int) ScaledDecimal::parse($scale['max'])) {
            return ['status' => 'error', 'code' => 'out_of_range'];
        }

        /** @var list<array{code: string, min: string, max: string, points: string}> $bands */
        $bands = $scheme['bands'];

        foreach ($bands as $band) {
            if ($rounded >= (int) ScaledDecimal::parse($band['min']) && $rounded <= (int) ScaledDecimal::parse($band['max'])) {
                return [
                    'status' => 'graded',
                    'band' => $band['code'],
                    'points' => $band['points'],
                    'rounded' => ScaledDecimal::format($rounded, $rounding['decimals']),
                ];
            }
        }

        // Unreachable for a valid scheme: bands cover the whole scale without gaps.
        return ['status' => 'error', 'code' => 'invalid_scheme'];
    }
}
