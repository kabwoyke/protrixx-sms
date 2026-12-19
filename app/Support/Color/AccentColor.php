<?php

declare(strict_types=1);

namespace App\Support\Color;

/**
 * A school picks any accent colour; documents and the parent portal header show it with white
 * text, so it is darkened (never lightened, hue kept) until white-on-accent and accent-on-white
 * both reach WCAG AA. A colour that already passes is returned unchanged.
 */
final class AccentColor
{
    private const WHITE = '#ffffff';

    private const STEP = 0.02;

    public static function accessible(string $hex, float $minimum = Contrast::AA_NORMAL_TEXT): string
    {
        $hex = strtolower(trim($hex));
        [$r, $g, $b] = Contrast::rgb($hex);

        for ($factor = 1.0; $factor > 0.0; $factor -= self::STEP) {
            $candidate = Contrast::hex((int) round($r * $factor), (int) round($g * $factor), (int) round($b * $factor));

            if (Contrast::ratio($candidate, self::WHITE) >= $minimum) {
                return $candidate;
            }
        }

        return '#000000';
    }
}
