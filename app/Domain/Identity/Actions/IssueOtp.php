<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Contracts\SmsGateway;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Models\OtpCode;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Creates a 6-digit one-time code for a phone and sends it by SMS. The code is stored hashed and
 * a new code cancels the previous one. Limited per phone so it cannot be used to spam a number.
 */
final class IssueOtp
{
    public const TTL_MINUTES = 10;

    public const MAX_PER_WINDOW = 3;

    public const WINDOW_SECONDS = 900;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  string  $phone  E.164
     * @return bool false when SMS is not available, so the caller can say so
     *
     * @throws TooManyAttempts
     */
    public function handle(string $phone, string $purpose): bool
    {
        if (! $this->sms->isAvailable()) {
            return false;
        }

        $key = 'otp:issue:'.hash('sha256', $phone.$purpose);

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_WINDOW)) {
            throw new TooManyAttempts(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        OtpCode::query()->where('phone', $phone)->where('purpose', $purpose)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        OtpCode::query()->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => self::hashCode($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $this->sms->send($phone, __('ui.otp.message', ['code' => $code, 'minutes' => self::TTL_MINUTES]));

        return true;
    }

    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
