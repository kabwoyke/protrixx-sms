<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

use Brick\Math\BigInteger;
use InvalidArgumentException;

/**
 * Exact decimal arithmetic for scores: values are integers scaled by 10^6, so rounding and
 * comparison never touch binary floats. Mirrors resources/js/lib/grading/decimal.ts.
 */
final class ScaledDecimal
{
    public const DIGITS = 6;

    public const FACTOR = 1_000_000;

    /** 10^n for n in 0..6, indexed by n. */
    private const POWERS = [1, 10, 100, 1_000, 10_000, 100_000, 1_000_000];

    /**
     * Parse "74.5" into 74_500_000. Anything that is not a plain non-negative decimal string
     * (numbers, signs, exponents, spaces, more than 6 decimals) returns null.
     */
    public static function parse(mixed $value): ?int
    {
        if (! is_string($value) || preg_match('/^([0-9]{1,9})(?:\.([0-9]{1,6}))?$/D', $value, $parts) !== 1) {
            return null;
        }

        $fraction = str_pad($parts[2] ?? '', self::DIGITS, '0');

        return ((int) $parts[1]) * self::FACTOR + (int) $fraction;
    }

    /**
     * The size of one rounding step at this precision, in scaled units.
     */
    public static function step(int $decimals): int
    {
        return self::POWERS[self::DIGITS - $decimals]
            ?? throw new InvalidArgumentException('Decimals must be between 0 and 6.');
    }

    /**
     * Round a scaled value to $decimals places. Values are never negative.
     */
    public static function round(int $scaled, string $mode, int $decimals): int
    {
        return self::roundRatio($scaled, 1, $mode, $decimals);
    }

    /**
     * Round $numerator / $denominator (in scaled units) once, exactly: a mean or a weighted mark is
     * never cut to six decimals before the scheme's rounding sees it. Papers marked out of
     * different totals make fractions too big for plain integers.
     */
    public static function roundRatio(int|BigInteger $numerator, int|BigInteger $denominator, string $mode, int $decimals): int
    {
        $unit = self::step($decimals);
        $divisor = BigInteger::of($denominator)->multipliedBy($unit);
        [$quotient, $remainder] = BigInteger::of($numerator)->quotientAndRemainder($divisor);
        $half = $remainder->multipliedBy(2)->compareTo($divisor);

        $roundUp = match ($mode) {
            'half_up' => $half >= 0,
            'half_even' => $half > 0 || ($half === 0 && $quotient->isOdd()),
            'down' => false,
            'up' => ! $remainder->isZero(),
            default => throw new InvalidArgumentException("Unknown rounding mode: {$mode}"),
        };

        return ($quotient->toInt() + ($roundUp ? 1 : 0)) * $unit;
    }

    /**
     * Print a scaled value with exactly $decimals places: format(70_000_000, 1) is "70.0".
     */
    public static function format(int $scaled, int $decimals): string
    {
        $whole = intdiv($scaled, self::FACTOR);

        if ($decimals === 0) {
            return (string) $whole;
        }

        $fraction = str_pad((string) ($scaled % self::FACTOR), self::DIGITS, '0', STR_PAD_LEFT);

        return $whole.'.'.substr($fraction, 0, $decimals);
    }
}
