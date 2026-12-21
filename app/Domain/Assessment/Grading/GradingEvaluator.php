<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

use Brick\Math\BigInteger;

/**
 * Authoritative grading. Pure: no Eloquent, no I/O, no facades. The TypeScript twin in
 * resources/js/lib/grading is advisory; when they disagree, this class is right. Both run every
 * fixture in grading-spec/fixtures.
 *
 * A missing mark is never zero: it is left out of a mean, and leaves a weighted grade incomplete.
 *
 * @phpstan-type Graded array{status: 'graded', band: string, points: string, rounded: string}
 * @phpstan-type Failed array{status: 'error', code: string}
 */
final class GradingEvaluator
{
    public function __construct(private readonly SchemeValidator $validator = new SchemeValidator) {}

    /**
     * @param  array<mixed>  $scheme  decoded scheme JSON
     * @param  mixed  $score  exact decimal string, or null when no mark was recorded
     * @return Graded|array{status: 'absent'}|Failed
     */
    public function evaluate(array $scheme, mixed $score): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        if ($score === null) {
            return ['status' => 'absent'];
        }

        $scaled = ScaledDecimal::parse($score);
        if ($scaled === null) {
            return $this->error('invalid_score');
        }

        return $this->grade($scheme, $scaled, 1);
    }

    /**
     * A mark out of a whole-number total, moved onto the scheme's scale. The result's `rounded` is
     * the value on the scale.
     *
     * @param  array<mixed>  $scheme
     * @param  mixed  $total  a whole number from 1 to 1000
     * @return Graded|array{status: 'absent'}|Failed
     */
    public function outOf(array $scheme, mixed $score, mixed $total): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        /** @var array{min: string, max: string} $scale */
        $scale = $scheme['scale'];
        $min = (int) ScaledDecimal::parse($scale['min']);
        $max = (int) ScaledDecimal::parse($scale['max']);

        // Beyond this a mark times the range would leave integer arithmetic.
        if ($max > 1000 * ScaledDecimal::FACTOR) {
            return $this->error('invalid_scheme');
        }

        if (! is_int($total) || $total < 1 || $total > 1000) {
            return $this->error('invalid_total');
        }

        if ($score === null) {
            return ['status' => 'absent'];
        }

        $scaled = ScaledDecimal::parse($score);
        if ($scaled === null) {
            return $this->error('invalid_score');
        }

        if ($scaled > $total * ScaledDecimal::FACTOR) {
            return $this->error('out_of_range');
        }

        $divisor = $total * ScaledDecimal::FACTOR;

        return $this->grade($scheme, $min * $divisor + $scaled * ($max - $min), $divisor);
    }

    /**
     * A level recorded directly, with no mark behind it.
     *
     * @param  array<mixed>  $scheme
     * @return array{status: 'graded', band: string, points: string}|array{status: 'absent'}|Failed
     */
    public function level(array $scheme, mixed $code): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        if ($code === null) {
            return ['status' => 'absent'];
        }

        foreach ($this->bands($scheme) as $band) {
            if ($band['code'] === $code) {
                return ['status' => 'graded', 'band' => $band['code'], 'points' => $band['points']];
            }
        }

        return $this->error('unknown_band');
    }

    /**
     * Several marks of one subject, combined as the scheme's aggregation says.
     *
     * @param  array<mixed>  $scheme
     * @param  list<mixed>  $scores  decimal strings or null
     * @return Graded|array{status: 'absent'}|array{status: 'incomplete'}|Failed
     */
    public function aggregate(array $scheme, array $scores): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        /** @var array{type: string, n?: int} $aggregation */
        $aggregation = $scheme['aggregation'] ?? ['type' => 'none'];
        if ($aggregation['type'] === 'none') {
            return $this->error('no_aggregation');
        }

        $present = [];
        foreach ($scores as $score) {
            if ($score === null) {
                continue;
            }
            $scaled = $this->inScale($scheme, $score);
            if (is_array($scaled)) {
                return $scaled;
            }
            $present[] = $scaled;
        }

        if ($present === []) {
            return ['status' => 'absent'];
        }

        if ($aggregation['type'] === 'best_n') {
            $n = $aggregation['n'] ?? 1;
            if (count($present) < $n) {
                return ['status' => 'incomplete'];
            }
            rsort($present);
            $present = array_slice($present, 0, $n);
        }

        return $this->grade($scheme, array_sum($present), count($present));
    }

    /**
     * Named components combined by the scheme's percentages.
     *
     * @param  array<mixed>  $scheme
     * @param  array<string, mixed>  $scores  component => decimal string or null
     * @return Graded|array{status: 'incomplete', missing: list<string>}|Failed
     */
    public function weighted(array $scheme, array $scores): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        /** @var list<array{component: string, percent: string}>|null $weighting */
        $weighting = $scheme['weighting'] ?? null;
        if ($weighting === null) {
            return $this->error('no_weighting');
        }

        if (array_diff(array_keys($scores), array_column($weighting, 'component')) !== []) {
            return $this->error('unknown_component');
        }

        $missing = [];
        $total = 0;
        foreach ($weighting as $part) {
            $score = $scores[$part['component']] ?? null;
            if ($score === null) {
                $missing[] = $part['component'];

                continue;
            }
            $scaled = $this->inScale($scheme, $score);
            if (is_array($scaled)) {
                return $scaled;
            }
            $total += $scaled * (int) ScaledDecimal::parse($part['percent']);
        }

        if ($missing !== []) {
            sort($missing);

            return ['status' => 'incomplete', 'missing' => $missing];
        }

        return $this->grade($scheme, $total, 100 * ScaledDecimal::FACTOR);
    }

    /** The most papers one subject score can be built from. */
    private const MAX_PARTS = 6;

    /**
     * Several papers made into one subject score. `sum` adds the marks and the totals; `weighted`
     * gives each paper's own percentage its weight, and the weights must add to 100. An exempt
     * paper is left out and the rest count for the whole; a paper with no mark leaves the subject
     * incomplete. A combined exam is weighted the same way, one part per exam.
     *
     * @param  array<mixed>  $scheme
     * @param  mixed  $method  'sum' or 'weighted'
     * @param  list<array{score: mixed, outOf: mixed, weight?: mixed, exempt?: bool}>  $papers
     * @return Graded|array{status: 'exempt'}|array{status: 'incomplete'}|Failed
     */
    public function papers(array $scheme, mixed $method, array $papers): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        /** @var array{min: string, max: string} $scale */
        $scale = $scheme['scale'];
        $min = (int) ScaledDecimal::parse($scale['min']);
        $max = (int) ScaledDecimal::parse($scale['max']);

        if ($max > 1000 * ScaledDecimal::FACTOR) {
            return $this->error('invalid_scheme');
        }

        if ($method !== 'sum' && $method !== 'weighted') {
            return $this->error('invalid_method');
        }

        if ($papers === [] || count($papers) > self::MAX_PARTS) {
            return $this->error('invalid_papers');
        }

        $weights = 0;
        foreach ($papers as $paper) {
            if (! is_int($paper['outOf']) || $paper['outOf'] < 1 || $paper['outOf'] > 1000) {
                return $this->error('invalid_total');
            }

            if ($method === 'weighted') {
                $weight = ScaledDecimal::parse($paper['weight'] ?? null);
                if ($weight === null || $weight === 0 || $weight > 100 * ScaledDecimal::FACTOR) {
                    return $this->error('invalid_papers');
                }
                $weights += $weight;
            }
        }

        if ($method === 'weighted' && $weights !== 100 * ScaledDecimal::FACTOR) {
            return $this->error('invalid_papers');
        }

        $sat = [];
        $counted = 0;
        $missing = false;
        foreach ($papers as $paper) {
            if ($paper['exempt'] ?? false) {
                continue;
            }
            $counted++;

            if ($paper['score'] === null) {
                $missing = true;

                continue;
            }

            $score = ScaledDecimal::parse($paper['score']);
            if ($score === null) {
                return $this->error('invalid_score');
            }

            if ($score > $paper['outOf'] * ScaledDecimal::FACTOR) {
                return $this->error('out_of_range');
            }

            $sat[] = [$score, $paper['outOf'], $method === 'weighted' ? (int) ScaledDecimal::parse($paper['weight'] ?? null) : 0];
        }

        if ($counted === 0) {
            return ['status' => 'exempt'];
        }

        if ($missing) {
            return ['status' => 'incomplete'];
        }

        [$numerator, $denominator] = $method === 'sum' ? $this->summed($sat) : $this->proportioned($sat);

        // The share of the marks, moved onto the scheme's scale.
        return $this->grade($scheme, $denominator->multipliedBy($min)->plus($numerator->multipliedBy($max - $min)), $denominator);
    }

    /**
     * The 8-4-4 mean grade: one subject for each compulsory choice, then the best of the rest, as
     * the scheme's `mean_grade` says. Equal points go to the higher mark, then the lower key.
     *
     * @param  array<mixed>  $scheme
     * @param  list<array{key: string, role: string|null, points: string|null, marks: string|null}>  $subjects  null points: no grade in that subject
     * @return array{status: 'graded', band: string, points: string, mean: string, marks: string, counted: list<string>}|array{status: 'incomplete', missing: list<string>}|Failed
     */
    public function meanGrade(array $scheme, array $subjects): array
    {
        if ($this->validator->validate($scheme) !== []) {
            return $this->error('invalid_scheme');
        }

        /** @var array{compulsory: list<array{any_of: list<string>}>, others: int, rounding: string}|null $rule */
        $rule = $scheme['mean_grade'] ?? null;
        if ($rule === null) {
            return $this->error('no_mean_grade');
        }

        $bands = [];
        foreach ($this->bands($scheme) as $band) {
            $bands[(int) ScaledDecimal::parse($band['points'])] = $band['code'];
        }

        $graded = [];
        foreach ($subjects as $subject) {
            if ($subject['points'] === null) {
                continue;
            }

            $points = ScaledDecimal::parse($subject['points']);
            $marks = ScaledDecimal::parse($subject['marks']);
            if ($points === null || $marks === null) {
                return $this->error('invalid_score');
            }

            if ($points < min(array_keys($bands)) || $points > max(array_keys($bands))) {
                return $this->error('out_of_range');
            }

            $graded[] = ['key' => $subject['key'], 'role' => $subject['role'] ?? 'other', 'points' => $points, 'marks' => $marks];
        }

        usort($graded, fn (array $a, array $b): int => [$b['points'], $b['marks'], $a['key']] <=> [$a['points'], $a['marks'], $b['key']]);

        $counted = [];
        $missing = [];
        foreach ($rule['compulsory'] as $slot) {
            $found = false;
            foreach ($graded as $i => $subject) {
                if (in_array($subject['role'], $slot['any_of'], true)) {
                    $counted[] = $subject;
                    unset($graded[$i]);
                    $found = true;

                    break;
                }
            }
            if (! $found) {
                $missing[] = implode('|', $slot['any_of']);
            }
        }

        $others = array_slice(array_values($graded), 0, $rule['others']);
        if (count($others) < $rule['others']) {
            $missing[] = 'others';
        }

        if ($missing !== []) {
            return ['status' => 'incomplete', 'missing' => $missing];
        }

        $counted = [...$counted, ...$others];
        $total = array_sum(array_column($counted, 'points'));
        $grade = ScaledDecimal::roundRatio($total, count($counted), $rule['rounding'], 0);

        return [
            'status' => 'graded',
            'band' => $bands[$grade],
            'points' => $this->plain($total),
            'mean' => ScaledDecimal::format(ScaledDecimal::roundRatio($total, count($counted), 'half_up', 4), 4),
            'marks' => $this->plain(array_sum(array_column($counted, 'marks'))),
            'counted' => array_column($counted, 'key'),
        ];
    }

    /** A scaled value without trailing zeros: 84, 341.5. */
    private function plain(int $scaled): string
    {
        return rtrim(rtrim(ScaledDecimal::format($scaled, ScaledDecimal::DIGITS), '0'), '.');
    }

    /**
     * All marks over all totals.
     *
     * @param  list<array{int, int, int}>  $papers  scaled score, total, weight
     * @return array{BigInteger, BigInteger}
     */
    private function summed(array $papers): array
    {
        return [
            BigInteger::of(array_sum(array_column($papers, 0))),
            BigInteger::of(array_sum(array_column($papers, 1)))->multipliedBy(ScaledDecimal::FACTOR),
        ];
    }

    /**
     * Each paper's share of its total, weighted, over the weights of the papers sat.
     *
     * @param  list<array{int, int, int}>  $papers
     * @return array{BigInteger, BigInteger}
     */
    private function proportioned(array $papers): array
    {
        $numerator = BigInteger::of(0);
        $totals = BigInteger::of(1);
        foreach ($papers as [$score, $outOf, $weight]) {
            $numerator = $numerator->multipliedBy($outOf)->plus($totals->multipliedBy($score)->multipliedBy($weight));
            $totals = $totals->multipliedBy($outOf);
        }

        return [$numerator, $totals->multipliedBy(ScaledDecimal::FACTOR)->multipliedBy(array_sum(array_column($papers, 2)))];
    }

    /**
     * @param  array<mixed>  $scheme  already validated
     * @return int|Failed the scaled mark, or why it cannot be used
     */
    private function inScale(array $scheme, mixed $score): int|array
    {
        $scaled = ScaledDecimal::parse($score);
        if ($scaled === null) {
            return $this->error('invalid_score');
        }

        /** @var array{min: string, max: string} $scale */
        $scale = $scheme['scale'];

        return $scaled < (int) ScaledDecimal::parse($scale['min']) || $scaled > (int) ScaledDecimal::parse($scale['max'])
            ? $this->error('out_of_range')
            : $scaled;
    }

    /**
     * Rounds numerator / denominator once and finds its band.
     *
     * @param  array<mixed>  $scheme  already validated
     * @return Graded|Failed
     */
    private function grade(array $scheme, int|BigInteger $numerator, int|BigInteger $denominator): array
    {
        /** @var array{min: string, max: string} $scale */
        $scale = $scheme['scale'];
        /** @var array{mode: string, decimals: int} $rounding */
        $rounding = $scheme['rounding'];

        $rounded = ScaledDecimal::roundRatio($numerator, $denominator, $rounding['mode'], $rounding['decimals']);

        if ($rounded < (int) ScaledDecimal::parse($scale['min']) || $rounded > (int) ScaledDecimal::parse($scale['max'])) {
            return $this->error('out_of_range');
        }

        foreach ($this->bands($scheme) as $band) {
            if ($rounded >= (int) ScaledDecimal::parse($band['min']) && $rounded <= (int) ScaledDecimal::parse($band['max'])) {
                return [
                    'status' => 'graded',
                    'band' => $band['code'],
                    'points' => $band['points'],
                    'rounded' => ScaledDecimal::format($rounded, $rounding['decimals']),
                ];
            }
        }

        return $this->error('invalid_scheme');
    }

    /**
     * @param  array<mixed>  $scheme  already validated
     * @return non-empty-list<array{code: string, min: string, max: string, points: string}>
     */
    private function bands(array $scheme): array
    {
        /** @var non-empty-list<array{code: string, min: string, max: string, points: string}> */
        return $scheme['bands'];
    }

    /** @return Failed */
    private function error(string $code): array
    {
        return ['status' => 'error', 'code' => $code];
    }
}
