<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Identity\Services\TwoFactor;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The second step of sign-in. Wrong codes are limited per account so a six-digit code cannot be
 * guessed, whatever IP address the guesses come from.
 */
final class VerifyTwoFactorChallenge
{
    public const MAX_ATTEMPTS = 5;

    public function __construct(private readonly TwoFactor $twoFactor) {}

    /**
     * @throws TooManyAttempts
     */
    public function handle(User $user, string $code): bool
    {
        $key = 'login:2fa:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManyAttempts(RateLimiter::availableIn($key));
        }

        if (! $this->twoFactor->verifyChallenge($user, $code)) {
            RateLimiter::hit($key, LoginThrottle::WINDOW_SECONDS);

            return false;
        }

        RateLimiter::clear($key);

        return true;
    }
}
