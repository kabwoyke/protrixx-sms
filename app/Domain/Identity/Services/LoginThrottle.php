<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Events\LoginLockedOut;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Locks sign-in after repeated failures, per identifier and per IP address, so neither one
 * account nor one attacker can be hammered. The window is the lockout length.
 */
final class LoginThrottle
{
    public const PER_IDENTIFIER = 5;

    public const PER_IP = 25;

    public const WINDOW_SECONDS = 900;

    /**
     * @throws TooManyAttempts
     */
    public function ensureNotLimited(string $identifierHash, ?string $ip): void
    {
        foreach ($this->keys($identifierHash, $ip) as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $seconds = RateLimiter::availableIn($key);
                event(new LoginLockedOut($identifierHash, $ip, $seconds));

                throw new TooManyAttempts($seconds);
            }
        }
    }

    public function recordFailure(string $identifierHash, ?string $ip): void
    {
        foreach (array_keys($this->keys($identifierHash, $ip)) as $key) {
            RateLimiter::hit($key, self::WINDOW_SECONDS);
        }
    }

    public function clear(string $identifierHash): void
    {
        RateLimiter::clear('login:id:'.$identifierHash);
    }

    /**
     * @return array<string, int> limiter key => maximum attempts
     */
    private function keys(string $identifierHash, ?string $ip): array
    {
        $keys = ['login:id:'.$identifierHash => self::PER_IDENTIFIER];

        if ($ip !== null) {
            $keys['login:ip:'.$ip] = self::PER_IP;
        }

        return $keys;
    }
}
