<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

/**
 * Checks a grading scheme (decoded JSON) against the invariants in grading-spec/README.md.
 * Pure: no framework, no I/O. Mirrors resources/js/lib/grading/validate.ts.
 */
final class SchemeValidator
{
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
            return $this->normalise($local);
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

        return $this->normalise($errors);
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
