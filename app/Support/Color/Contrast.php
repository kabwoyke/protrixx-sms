<?php

declare(strict_types=1);

namespace App\Support\Color;

use InvalidArgumentException;

/**
 * WCAG 2.1 contrast maths. Mirrors resources/js/lib/contrast.ts exactly; both are checked against
 * the same fixtures (tests/fixtures/contrast-parity.json) so the browser and the server agree.
 */
final class Contrast
{
    public const AA_NORMAL_TEXT = 4.5;

    public static function isHex(string $hex): bool
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $hex) === 1;
    }

    /**
     * @return array{int, int, int}
     */
    public static function rgb(string $hex): array
    {
        if (! self::isHex(trim($hex))) {
            throw new InvalidArgumentException("Expected a 6-digit hex colour, got \"{$hex}\"");
        }

        $value = (int) hexdec(substr(trim($hex), 1));

        return [($value >> 16) & 255, ($value >> 8) & 255, $value & 255];
    }

    public static function hex(int $r, int $g, int $b): string
    {
        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $channel): float {
            $c = $channel / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    public static function ratio(string $foreground, string $background): float
    {
        $a = self::luminance($foreground);
        $b = self::luminance($background);
        [$lighter, $darker] = $a >= $b ? [$a, $b] : [$b, $a];

        return ($lighter + 0.05) / ($darker + 0.05);
    }
}
