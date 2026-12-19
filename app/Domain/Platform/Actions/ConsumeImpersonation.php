<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\Impersonation;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Opens the support session on the school's host. The token is looked up inside the current school
 * only, can be used once, and only within its short window. The person is signed in as the school
 * user, the real admin goes into the request context, so every audit row from then on names both.
 */
final class ConsumeImpersonation
{
    public const SESSION_KEY = 'impersonation_id';

    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(string $token): bool
    {
        $impersonation = DB::transaction(function () use ($token): ?Impersonation {
            $row = Impersonation::query()->where('token_hash', Impersonation::hashToken($token))->lockForUpdate()->first();

            if ($row === null
                || $row->consumed_at !== null
                || $row->ended_at !== null
                || ! $row->expires_at->isFuture()
                || $row->created_at === null
                || $row->created_at->addSeconds(Impersonation::LINK_LIFETIME_SECONDS)->isPast()
                || ! SchoolMembership::query()->where('user_id', $row->user_id)->where('status', 'active')->exists()) {
                return null;
            }

            $row->forceFill(['consumed_at' => now()])->save();

            return $row;
        });

        $user = $impersonation?->user;

        if ($impersonation === null || $user === null) {
            return false;
        }

        Session::invalidate();
        Context::add('impersonator_id', $impersonation->platform_admin_id);
        Auth::guard('web')->login($user);
        Session::regenerate();
        Session::put(self::SESSION_KEY, $impersonation->id);

        $this->audit->handle('impersonation.opened', $impersonation, actor: AuditActor::user($user->id));

        return true;
    }
}
