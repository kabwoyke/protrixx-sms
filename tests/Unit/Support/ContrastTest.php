<?php

declare(strict_types=1);

use App\Support\Color\AccentColor;
use App\Support\Color\Contrast;

$fixture = json_decode((string) file_get_contents(__DIR__.'/../../fixtures/contrast-parity.json'), true);

it('matches the shared parity fixtures (same numbers as the TypeScript version)', function (string $foreground, string $background, float $ratio) use ($fixture): void {
    expect(abs(Contrast::ratio($foreground, $background) - $ratio))->toBeLessThanOrEqual($fixture['tolerance']);
})->with(array_map('array_values', $fixture['pairs']));

it('accepts only six-digit hex colours', function (): void {
    expect(Contrast::isHex('#149EE2'))->toBeTrue()
        ->and(Contrast::isHex('149EE2'))->toBeFalse()
        ->and(Contrast::isHex('#fff'))->toBeFalse()
        ->and(Contrast::isHex('#14 9EE2'))->toBeFalse()
        ->and(Contrast::isHex('red'))->toBeFalse();
    expect(fn () => Contrast::rgb('red'))->toThrow(InvalidArgumentException::class);
});

describe('accent darkening', function (): void {
    it('leaves a colour that already passes alone', function (): void {
        expect(AccentColor::accessible('#0D6996'))->toBe('#0d6996')->and(AccentColor::accessible('#000000'))->toBe('#000000');
    });

    it('darkens the brand blue until white text passes AA', function (): void {
        $result = AccentColor::accessible('#149EE2');

        expect($result)->not->toBe('#149ee2')->and(Contrast::ratio($result, '#ffffff'))->toBeGreaterThanOrEqual(4.5);
    });

    it('makes every colour accessible, even pale ones, and never lightens', function (string $hex): void {
        $result = AccentColor::accessible($hex);

        expect(Contrast::ratio($result, '#ffffff'))->toBeGreaterThanOrEqual(4.5)
            ->and(Contrast::luminance($result))->toBeLessThanOrEqual(Contrast::luminance($hex) + 1e-9);
    })->with(['#ffff00', '#ffffff', '#f4c20d', '#00ff00', '#ff69b4', '#aaaaaa', '#123456', '#E2A914']);

    it('rejects anything that is not a hex colour', function (): void {
        expect(fn () => AccentColor::accessible('javascript:alert(1)'))->toThrow(InvalidArgumentException::class);
    });
});
