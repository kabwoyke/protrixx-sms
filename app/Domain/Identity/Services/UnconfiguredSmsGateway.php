<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Contracts\SmsGateway;
use RuntimeException;

/**
 * Production binding until an SMS provider is chosen. Refuses to send, so a flow can never
 * pretend a message went out.
 */
final class UnconfiguredSmsGateway implements SmsGateway
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function send(string $phone, string $message): void
    {
        throw new RuntimeException('No SMS provider is configured. Decide on one first (OPEN-QUESTIONS Q3).');
    }
}
