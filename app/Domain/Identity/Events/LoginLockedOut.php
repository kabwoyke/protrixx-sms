<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

/** Fired when throttling blocks an attempt. */
final readonly class LoginLockedOut
{
    public function __construct(public string $identifierHash, public ?string $ip, public int $retryAfterSeconds) {}
}
