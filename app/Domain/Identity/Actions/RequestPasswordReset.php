<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Support\LoginIdentifier;
use App\Domain\Identity\Support\SchoolMembers;
use Illuminate\Support\Facades\Password;

/**
 * Starts a password reset for a member of the current school: an email link, or a code by SMS.
 * It says nothing about whether the account exists, so it cannot be used to find out who is a
 * member. Callers show the same "if that account exists, we sent instructions" message always.
 */
final class RequestPasswordReset
{
    public const OTP_PURPOSE = 'password_reset';

    public function __construct(private readonly IssueOtp $otp, private readonly RecordAudit $audit) {}

    /**
     * @throws TooManyAttempts when too many codes were requested for one phone
     */
    public function handle(string $typedIdentifier): void
    {
        $identifier = LoginIdentifier::parse($typedIdentifier);

        if ($identifier === null) {
            return;
        }

        $user = SchoolMembers::findByIdentifier($identifier);

        if ($user === null) {
            return;
        }

        $this->audit->handle('auth.password_reset_requested', after: ['via' => $identifier->kind], actor: AuditActor::user($user->id));

        if ($identifier->isPhone()) {
            $this->otp->handle($identifier->value, self::OTP_PURPOSE);

            return;
        }

        Password::broker()->sendResetLink(['email' => $identifier->value]);
    }
}
