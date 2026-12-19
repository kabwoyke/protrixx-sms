<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The few operations that must reach across schools because the data they act on belongs to a
 * person, not to one school. Each is narrow, takes a user, and returns nothing a caller could
 * use to browse another school's data. Add to this class only with a reviewer's sign-off.
 */
final class CrossTenant
{
    /**
     * The audit trail across all schools, for the Protrixx console. Callers must already be
     * authorised as a platform admin.
     *
     * @return Builder<AuditLog>
     */
    public static function auditLogs(): Builder
    {
        return AuditLog::withoutGlobalScopes();
    }

    /**
     * Deletes every API token of a person in every school (used when their password changes).
     */
    public static function revokeAllTokensOf(User $user): void
    {
        PersonalAccessToken::withoutGlobalScopes()
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->getKey())
            ->delete();
    }
}
