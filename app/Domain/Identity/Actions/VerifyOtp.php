<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\OtpCode;

/**
 * Checks a code against the newest live code for that phone and purpose. A code allows a few
 * wrong guesses and is then burned; a correct code is consumed so it works once.
 */
final class VerifyOtp
{
    public const MAX_ATTEMPTS = 5;

    public function handle(string $phone, string $purpose, string $code): bool
    {
        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($otp === null) {
            return false;
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->forceFill(['consumed_at' => now()])->save();

            return false;
        }

        $otp->increment('attempts');

        if (! hash_equals($otp->code_hash, IssueOtp::hashCode(trim($code)))) {
            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->forceFill(['consumed_at' => now()])->save();
            }

            return false;
        }

        $otp->forceFill(['consumed_at' => now()])->save();

        return true;
    }
}
