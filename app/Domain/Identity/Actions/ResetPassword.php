<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Support\LoginIdentifier;
use App\Domain\Identity\Support\SchoolMembers;
use App\Models\User;
use Illuminate\Support\Facades\Password;

/**
 * Completes a password reset, either with the emailed token or with the SMS code. Only a member
 * of the current school can reset here. A reset signs the person out everywhere.
 */
final class ResetPassword
{
    public function __construct(private readonly VerifyOtp $otp, private readonly ChangePassword $changePassword) {}

    public function withEmailToken(string $email, string $token, string $newPassword): bool
    {
        $identifier = LoginIdentifier::parse($email);
        $user = $identifier === null || $identifier->isPhone() ? null : SchoolMembers::findByIdentifier($identifier);

        if ($user === null) {
            return false;
        }

        $status = Password::broker()->reset(
            ['email' => $user->email, 'token' => $token, 'password' => $newPassword, 'password_confirmation' => $newPassword],
            fn (User $u, string $password) => $this->changePassword->handle($u, $password),
        );

        return $status === Password::PASSWORD_RESET;
    }

    public function withSmsCode(string $phone, string $code, string $newPassword): bool
    {
        $identifier = LoginIdentifier::parse($phone);
        $user = $identifier === null || ! $identifier->isPhone() ? null : SchoolMembers::findByIdentifier($identifier);

        if ($user === null || ! $this->otp->handle($identifier->value, RequestPasswordReset::OTP_PURPOSE, $code)) {
            return false;
        }

        $this->changePassword->handle($user, $newPassword);

        return true;
    }
}
