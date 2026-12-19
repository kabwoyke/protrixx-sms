<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use App\Models\UserSession;

/**
 * Signs a person out of devices: every one, every one except the current, or a single one.
 * Also used after a password change so a stolen session does not survive it.
 */
final class EndOtherSessions
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function everywhere(User $user): void
    {
        UserSession::query()->where('user_id', $user->id)->delete();
    }

    public function exceptCurrent(User $user, string $currentSessionId): void
    {
        SupportSession::forbid();

        $count = UserSession::query()->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();

        if ($count > 0) {
            $this->audit->handle('auth.sessions_revoked', after: ['count' => $count], actor: AuditActor::user($user->id));
        }
    }

    /** Only ever removes a session that belongs to this user. */
    public function one(User $user, string $sessionId): bool
    {
        SupportSession::forbid();

        $ended = UserSession::query()->where('user_id', $user->id)->where('id', $sessionId)->delete() > 0;

        if ($ended) {
            $this->audit->handle('auth.session_revoked', actor: AuditActor::user($user->id));
        }

        return $ended;
    }
}
