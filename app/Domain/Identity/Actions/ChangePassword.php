<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use App\Support\Tenancy\CrossTenant;
use Illuminate\Support\Facades\DB;

/**
 * Sets a new password and ends every other way into the account: all sessions (the caller may
 * keep one) and all API tokens. A password change that left old sessions alive would not help
 * a person whose phone was stolen.
 */
final class ChangePassword
{
    public function __construct(private readonly EndOtherSessions $sessions, private readonly RecordAudit $audit) {}

    public function handle(User $user, string $newPassword, ?string $keepSessionId = null): void
    {
        SupportSession::forbid();

        DB::transaction(function () use ($user, $newPassword, $keepSessionId): void {
            $user->forceFill(['password' => $newPassword])->save();

            $keepSessionId === null
                ? $this->sessions->everywhere($user)
                : $this->sessions->exceptCurrent($user, $keepSessionId);

            // Tokens of every school, not only this one: the password is global.
            CrossTenant::revokeAllTokensOf($user);

            $this->audit->handle('auth.password_changed', actor: AuditActor::user($user->id));
        });
    }
}
