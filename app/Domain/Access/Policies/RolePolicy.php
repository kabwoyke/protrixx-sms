<?php

declare(strict_types=1);

namespace App\Domain\Access\Policies;

use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue;
use App\Models\User;

/** Who may see and change roles. Schools' own roles only: tenant scoping already hides the rest. */
final class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionCatalogue::ROLES_VIEW) || $user->can(PermissionCatalogue::ROLES_MANAGE);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionCatalogue::ROLES_MANAGE);
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can(PermissionCatalogue::ROLES_MANAGE);
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can(PermissionCatalogue::ROLES_MANAGE);
    }
}
