<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * The team is always the current school. The package may ask to set it (its own tests and a few
 * code paths do); that is ignored on purpose, so a role check can never be pointed at a school
 * other than the one the request is for.
 */
final class TenantTeamResolver implements PermissionsTeamResolver
{
    public function getPermissionsTeamId(): ?string
    {
        return Tenancy::current();
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        // Intentionally empty: Tenancy is the single source of truth for the school.
    }
}
