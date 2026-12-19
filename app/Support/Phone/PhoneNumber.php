<?php

declare(strict_types=1);

namespace App\Support\Phone;

use Propaganistas\LaravelPhone\PhoneNumber as LibPhoneNumber;
use Throwable;

/**
 * The one place that turns user-typed phone numbers into E.164 (+2547XXXXXXXX). Accepts 07...,
 * 01..., 2547..., +2547... and 7XXXXXXXX; returns null for anything that is not a valid Kenyan
 * number. Never log the input or the result.
 */
final class PhoneNumber
{
    public static function normalize(string $raw): ?string
    {
        $raw = trim($raw);

        if ($raw === '' || strlen($raw) > 20) {
            return null;
        }

        try {
            $number = new LibPhoneNumber($raw, 'KE');

            return $number->isValid() && $number->isOfCountry('KE') ? $number->formatE164() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** True when the text looks like it is meant to be a phone number rather than an email. */
    public static function looksLikePhone(string $raw): bool
    {
        return ! str_contains($raw, '@') && preg_match('/^[+\d][\d\s\-()]{5,}$/', trim($raw)) === 1;
    }
}
