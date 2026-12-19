<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\Impersonation;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Suspends or reactivates a school. A suspension needs a reason, signs out nobody explicitly (the
 * school's pages simply stop answering) and ends every support session still open there.
 */
final class ChangeSchoolStatus
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function suspend(PlatformAdmin $by, Tenant $school, string $reason): void
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 300) {
            throw ValidationException::withMessages(['reason' => __('ui.console.school.reason_required')]);
        }

        if (! $school->isActive()) {
            return;
        }

        DB::transaction(function () use ($by, $school, $reason): void {
            $school->suspend();

            Tenancy::run($school->id, function (): void {
                Impersonation::query()->whereNull('ended_at')->update(['ended_at' => now(), 'ended_by' => 'suspension']);
            });

            $this->audit->handle('tenant.suspended', $school, null, ['reason' => $reason], AuditActor::platformAdmin($by->id), $school->id);
        });
    }

    public function reactivate(PlatformAdmin $by, Tenant $school): void
    {
        if ($school->isActive()) {
            return;
        }

        DB::transaction(function () use ($by, $school): void {
            $school->reactivate();
            $this->audit->handle('tenant.reactivated', $school, null, null, AuditActor::platformAdmin($by->id), $school->id);
        });
    }
}
