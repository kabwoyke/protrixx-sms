<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

/**
 * Checks a grading scheme (decoded JSON) against the invariants in grading-spec/README.md.
 * Pure: no framework, no I/O. Mirrors resources/js/lib/grading/validate.ts.
 */
final class SchemeValidator
{
    private const AGGREGATIONS = ['none', 'mean', 'best_n'];

    /** The kinds of subject a mean grade rule can ask for. */
    public const ROLES = ['mathematics', 'english', 'kiswahili', 'science', 'humanity', 'technical', 'other'];

    /** Widest scale whose marks can be combined without leaving exact integer arithmetic. */
    private const MAX_COMBINABLE = 1000 * ScaledDecimal::FACTOR;

    private const ROUNDING_MODES = ['half_up', 'half_even', 'down', 'up'];

    /**
     * @param  array<mixed>  $scheme
     * @return list<string> sorted, unique error codes; empty when the scheme is valid
     */
    public function validate(array $scheme): array
    {
        $parsed = $this->parseStructure($scheme);

        if ($parsed === null) {
            return ['invalid_structure'];
        }

        [$scaleMin, $scaleMax, $decimals, $bands] = $parsed;

        $combining = $this->combiningErrors($scheme, $scaleMax);
        $meanGrade = $this->meanGradeErrors($scheme, array_column($bands, 'points'));
        if ($combining !== null && $meanGrade !== null) {
            $combining = [...$combining, ...$meanGrade];
        }
        if ($combining === null || $meanGrade === null) {
            return ['invalid_structure'];
        }
        $step = ScaledDecimal::step($decimals);

        $local = [];
        $codes = [];
        foreach ($bands as $band) {
            if ($band['min'] > $band['max']) {
                $local[] = 'invalid_band';
            }

            if ($band['min'] % $step !== 0 || $band['max'] % $step !== 0) {
                $local[] = 'bound_precision';
            }

            if (in_array($band['code'], $codes, true)) {
                $local[] = 'duplicate_band_code';
            }
            $codes[] = $band['code'];
        }

        if ($local !== []) {
            return $this->normalise([...$local, ...$combining]);
        }

        usort($bands, fn (array $a, array $b): int => $a['min'] <=> $b['min']);

        $errors = [];
        $previous = null;
        foreach ($bands as $band) {
            if ($previous !== null) {
                if ($band['min'] <= $previous['max']) {
                    $errors[] = 'bands_overlap';
                } elseif ($band['min'] > $previous['max'] + $step) {
                    $errors[] = 'bands_gap';
                }

                if ($band['points'] < $previous['points']) {
                    $errors[] = 'points_not_monotonic';
                }
            }
            $previous = $band;
        }

        $first = $bands[0];
        $last = $bands[count($bands) - 1];

        if ($first['min'] > $scaleMin || $last['max'] < $scaleMax) {
            $errors[] = 'scale_not_covered';
        }

        if ($first['min'] < $scaleMin || $last['max'] > $scaleMax) {
            $errors[] = 'bands_outside_scale';
        }

        return $this->normalise([...$errors, ...$combining]);
    }

    /**
     * Checks the optional aggregation and weighting. Null means they are not even the right shape.
     *
     * @param  array<mixed>  $scheme
     * @return list<string>|null
     */
    private function combiningErrors(array $scheme, int $scaleMax): ?array
    {
        $errors = [];
        $combines = false;

        if (array_key_exists('aggregation', $scheme) && $scheme['aggregation'] !== null) {
            $aggregation = $scheme['aggregation'];
            $type = is_array($aggregation) ? ($aggregation['type'] ?? null) : null;
            $n = is_array($aggregation) ? ($aggregation['n'] ?? null) : null;

            if (! in_array($type, self::AGGREGATIONS, true) || ($type === 'best_n' && (! is_int($n) || $n < 1))) {
                return null;
            }
            $combines = $type !== 'none';
        }

        if (array_key_exists('weighting', $scheme) && $scheme['weighting'] !== null) {
            $weighting = $scheme['weighting'];
            if (! is_array($weighting) || $weighting === [] || ! array_is_list($weighting)) {
                return null;
            }

            $names = [];
            $total = 0;
            foreach ($weighting as $part) {
                $name = is_array($part) ? ($part['component'] ?? null) : null;
                $percent = is_array($part) ? ScaledDecimal::parse($part['percent'] ?? null) : null;

                if (! is_string($name) || $name === '' || $percent === null || $percent === 0) {
                    return null;
                }
                if (in_array($name, $names, true)) {
                    $errors[] = 'duplicate_component';
                }
                $names[] = $name;
                $total += $percent;
            }

            if ($errors === [] && $total !== 100 * ScaledDecimal::FACTOR) {
                $errors[] = 'weighting_sum';
            }
            $combines = true;
        }

        return $combines && $scaleMax > self::MAX_COMBINABLE ? null : $errors;
    }

    /**
     * Checks the optional mean grade rule. Null means it is not even the right shape.
     *
     * @param  array<mixed>  $scheme
     * @param  list<int>  $points
     * @return list<string>|null
     */
    private function meanGradeErrors(array $scheme, array $points): ?array
    {
        if (! array_key_exists('mean_grade', $scheme)) {
            return [];
        }

        $rule = $scheme['mean_grade'];
        $compulsory = is_array($rule) ? ($rule['compulsory'] ?? null) : null;
        $others = is_array($rule) ? ($rule['others'] ?? null) : null;

        if (! is_array($rule) || ! is_array($compulsory) || ! array_is_list($compulsory) || ! is_int($others) || $others < 0 || $others > 20
            || ! in_array($rule['rounding'] ?? null, self::ROUNDING_MODES, true)) {
            return null;
        }

        $asked = [];
        foreach ($compulsory as $slot) {
            $roles = is_array($slot) ? ($slot['any_of'] ?? null) : null;
            if (! is_array($roles) || $roles === [] || ! array_is_list($roles) || array_diff($roles, self::ROLES) !== []) {
                return null;
            }
            $asked = [...$asked, ...$roles];
        }

        if ($compulsory === [] && $others === 0) {
            return null;
        }

        $errors = count($asked) === count(array_unique($asked)) ? [] : ['duplicate_role'];

        sort($points);
        foreach ($points as $i => $value) {
            if ($value % ScaledDecimal::FACTOR !== 0 || ($i > 0 && $value !== $points[$i - 1] + ScaledDecimal::FACTOR)) {
                $errors[] = 'mean_grade_points';
            }
        }

        return $errors;
    }

    /**
     * @param  array<mixed>  $scheme
     * @return array{0: int, 1: int, 2: int, 3: list<array{code: string, min: int, max: int, points: int}>}|null
     */
    private function parseStructure(array $scheme): ?array
    {
        $scale = $scheme['scale'] ?? null;
        $rounding = $scheme['rounding'] ?? null;
        $bands = $scheme['bands'] ?? null;

        if (! is_array($scale) || ! is_array($rounding) || ! is_array($bands) || $bands === [] || ! array_is_list($bands)) {
            return null;
        }

        $scaleMin = ScaledDecimal::parse($scale['min'] ?? null);
        $scaleMax = ScaledDecimal::parse($scale['max'] ?? null);
        $decimals = $rounding['decimals'] ?? null;

        if (($scale['type'] ?? null) !== 'marks'
            || $scaleMin === null
            || $scaleMax === null
            || $scaleMin > $scaleMax
            || ! in_array($rounding['mode'] ?? null, self::ROUNDING_MODES, true)
            || ! is_int($decimals)
            || $decimals < 0
            || $decimals > 3
        ) {
            return null;
        }

        $parsed = [];
        foreach ($bands as $band) {
            if (! is_array($band)) {
                return null;
            }

            $code = $band['code'] ?? null;
            $label = $band['label'] ?? null;
            $min = ScaledDecimal::parse($band['min'] ?? null);
            $max = ScaledDecimal::parse($band['max'] ?? null);
            $points = ScaledDecimal::parse($band['points'] ?? null);

            if (! is_string($code) || $code === '' || ! is_string($label) || $label === '' || $min === null || $max === null || $points === null) {
                return null;
            }

            $parsed[] = ['code' => $code, 'min' => $min, 'max' => $max, 'points' => $points];
        }

        return [$scaleMin, $scaleMax, $decimals, $parsed];
    }

    /**
     * @param  list<string>  $errors
     * @return list<string>
     */
    private function normalise(array $errors): array
    {
        $errors = array_values(array_unique($errors));
        sort($errors);

        return $errors;
    }
}
