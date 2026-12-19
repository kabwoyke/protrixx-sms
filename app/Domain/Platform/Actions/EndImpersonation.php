<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\Impersonation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Session;

/** Ends a support session, by the admin ('exit') or by the clock ('expiry'), and signs the school user out here. */
final class EndImpersonation
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(string $impersonationId, string $endedBy): void
    {
        $row = Impersonation::query()->whereKey($impersonationId)->first();

        if ($row !== null && $row->ended_at === null) {
            $row->forceFill(['ended_at' => now(), 'ended_by' => $endedBy])->save();
            $this->audit->handle('impersonation.ended', $row, null, ['ended_by' => $endedBy], AuditActor::platformAdmin($row->platform_admin_id), $row->tenant_id);
        }

        Auth::guard('web')->logout();
        Session::invalidate();
        Session::regenerateToken();
        Context::forget('impersonator_id');
    }
}
