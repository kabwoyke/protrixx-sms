<?php

declare(strict_types=1);

namespace App\Domain\Identity\Contracts;

/**
 * How the platform sends a text message. Only a fake exists today: a metered provider is an
 * open decision (docs/OPEN-QUESTIONS.md Q3), so production reports itself unavailable and
 * features that need SMS (phone OTP) switch off instead of failing.
 */
interface SmsGateway
{
    /** Whether messages can really be delivered. Gate UI and flows on this. */
    public function isAvailable(): bool;

    /**
     * @param  string  $phone  E.164
     */
    public function send(string $phone, string $message): void;
}
