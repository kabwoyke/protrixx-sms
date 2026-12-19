<?php

declare(strict_types=1);

namespace App\Domain\Identity\Support;

use App\Support\Phone\PhoneNumber;

/**
 * What a person typed into the "email or phone" box, normalised. Email is lowercased; phone is
 * E.164. Never log or store the value; use hash() where a key is needed.
 */
final readonly class LoginIdentifier
{
    private function __construct(public string $kind, public string $value) {}

    public static function parse(string $input): ?self
    {
        $input = trim($input);

        if ($input === '' || strlen($input) > 254) {
            return null;
        }

        if (PhoneNumber::looksLikePhone($input)) {
            $phone = PhoneNumber::normalize($input);

            return $phone === null ? null : new self('phone', $phone);
        }

        return filter_var($input, FILTER_VALIDATE_EMAIL) === false ? null : new self('email', mb_strtolower($input));
    }

    public function isPhone(): bool
    {
        return $this->kind === 'phone';
    }

    /** Stable, non-reversible key for throttling and audit, so the raw value is never stored. */
    public function hash(): string
    {
        return self::hashRaw($this->value);
    }

    public static function hashRaw(string $input): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($input)), (string) config('app.key'));
    }
}
