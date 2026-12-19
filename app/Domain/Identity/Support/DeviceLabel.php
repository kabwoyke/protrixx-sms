<?php

declare(strict_types=1);

namespace App\Domain\Identity\Support;

/**
 * A short human label ("Chrome on Android") from a user-agent string, for the device list.
 * Deliberately coarse: it is a hint for recognising your own devices, not fingerprinting.
 */
final class DeviceLabel
{
    public static function from(?string $userAgent): string
    {
        if ($userAgent === null || $userAgent === '') {
            return __('ui.account.devices.unknown');
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => __('ui.account.devices.browser'),
        };

        $system = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        return $system === null ? $browser : __('ui.account.devices.label', ['browser' => $browser, 'system' => $system]);
    }

    /** An opaque handle for a session id, so the real id never reaches the page. */
    public static function handle(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 32);
    }
}
