<?php

declare(strict_types=1);

namespace App\Domain\Audit\Listeners;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Events\LoginFailed;
use App\Domain\Identity\Events\LoginLockedOut;
use App\Domain\Identity\Events\LoginSucceeded;

/**
 * Turns sign-in events into audit rows. The events carry ids and a keyed hash only, so a failed
 * attempt is recorded without keeping the email or phone number that was typed.
 */
final class AuditAuthEvents
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function succeeded(LoginSucceeded $event): void
    {
        $this->audit->handle('auth.login', actor: AuditActor::user($event->userId), ip: $event->ip);
    }

    public function failed(LoginFailed $event): void
    {
        $this->audit->handle('auth.login_failed', after: ['identifier_hash' => $event->identifierHash, 'reason' => $event->reason], actor: AuditActor::system(), ip: $event->ip);
    }

    public function lockedOut(LoginLockedOut $event): void
    {
        $this->audit->handle('auth.locked_out', after: ['identifier_hash' => $event->identifierHash, 'retry_after_seconds' => $event->retryAfterSeconds], actor: AuditActor::system(), ip: $event->ip);
    }
}
