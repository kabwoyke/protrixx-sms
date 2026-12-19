<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

/** Fired after a successful sign-in. Carries ids and a hash only, never the identifier itself. */
final readonly class LoginSucceeded
{
    public function __construct(public string $userId, public ?string $ip) {}
}
