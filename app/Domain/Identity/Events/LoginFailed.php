<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

/** Fired after a failed sign-in. The identifier is a keyed hash, never the typed value. */
final readonly class LoginFailed
{
    public function __construct(public string $identifierHash, public ?string $ip, public string $reason) {}
}
