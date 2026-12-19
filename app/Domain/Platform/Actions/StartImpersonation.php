<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\Impersonation;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Begins a support session as one member of a school. It needs a written reason, only an active
 * member of an active school can be impersonated, and the result is a link that works once, within
 * two minutes, on that school's own host (sessions are per host, so the console never shares one).
 */
final class StartImpersonation
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @return string the one-time URL to open on the school's host
     *
     * @throws ValidationException
     */
    public function handle(PlatformAdmin $by, Tenant $school, string $userId, string $reason): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 300) {
            throw ValidationException::withMessages(['reason' => __('ui.console.impersonate.reason_required')]);
        }

        if (! $school->isActive() || $by->isDisabled()) {
            throw ValidationException::withMessages(['user' => __('ui.console.impersonate.unavailable')]);
        }

        return Tenancy::run($school->id, function () use ($by, $school, $userId, $reason): string {
            $member = SchoolMembership::query()->where('user_id', $userId)->where('status', 'active')->first();

            if ($member === null) {
                throw ValidationException::withMessages(['user' => __('ui.console.impersonate.not_a_member')]);
            }

            $token = bin2hex(random_bytes(24));

            $impersonation = DB::transaction(function () use ($by, $userId, $reason, $token): Impersonation {
                $impersonation = Impersonation::query()->create([
                    'platform_admin_id' => $by->id,
                    'user_id' => $userId,
                    'reason' => $reason,
                    'token_hash' => Impersonation::hashToken($token),
                    'expires_at' => now()->addMinutes((int) config('protrixx.impersonation_minutes')),
                ]);

                $this->audit->handle('impersonation.started', $impersonation, null, ['user_id' => $userId, 'reason' => $reason, 'expires_at' => $impersonation->expires_at->toIso8601String()], AuditActor::platformAdmin($by->id), $impersonation->tenant_id);

                return $impersonation;
            });

            unset($impersonation);

            return route('impersonation.consume', ['school' => $school->slug, 'token' => $token]);
        });
    }
}
