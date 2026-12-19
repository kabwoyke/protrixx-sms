<?php

declare(strict_types=1);

namespace App\Domain\Identity\Support;

use Illuminate\Validation\Rules\Password;

/**
 * The one password policy. Length matters more than symbols, so: at least 10 characters with a
 * letter and a number. (Breach lookups call an outside service, so they are not used.)
 */
final class PasswordRules
{
    public const MIN_LENGTH = 10;

    /**
     * @return list<mixed>
     */
    public static function new(): array
    {
        return ['required', 'string', 'max:128', Password::min(self::MIN_LENGTH)->letters()->numbers()];
    }
}
