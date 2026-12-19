<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

/**
 * Never sends anything. Keeps messages in memory for tests and, outside tests, writes them to the
 * log so a developer can read an OTP. The log line passes through central redaction, which masks
 * the phone number. Never bound in production.
 */
final class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{phone: string, message: string}> */
    public static array $sent = [];

    public function isAvailable(): bool
    {
        return true;
    }

    public function send(string $phone, string $message): void
    {
        self::$sent[] = ['phone' => $phone, 'message' => $message];

        if (! app()->runningUnitTests()) {
            Log::info('Fake SMS (not sent): '.$message);
        }
    }

    public static function reset(): void
    {
        self::$sent = [];
    }

    /** The most recent 6-digit code sent to a phone, for tests. */
    public static function lastCodeFor(string $phone): ?string
    {
        foreach (array_reverse(self::$sent) as $sms) {
            if ($sms['phone'] === $phone && preg_match('/\b(\d{6})\b/', $sms['message'], $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }
}
