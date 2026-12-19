<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Exceptions\WouldLockOutSchool;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;

/**
 * Guards against a school locking itself out. Call hasManager() at the start of a change to
 * roles or to who holds them, and handle() with that answer after the change, inside the same
 * transaction: if somebody could manage roles before and nobody can now, it throws and the
 * transaction rolls the change back. A school that has no manager yet (just created) is free to
 * set itself up.
 */
final class EnsureRolesStayManageable
{
    public function hasManager(): bool
    {
        $userIds = SchoolMembership::query()->where('status', 'active')->pluck('user_id');

        return User::query()->whereIn('id', $userIds)->get()
            ->contains(fn (User $user): bool => $user->can(PermissionCatalogue::ROLES_MANAGE));
    }

    /**
     * @throws WouldLockOutSchool
     */
    public function handle(bool $hadManagerBefore): void
    {
        if ($hadManagerBefore && ! $this->hasManager()) {
            throw new WouldLockOutSchool;
        }
    }
}
