<?php

declare(strict_types=1);

namespace App\Domain\Identity\Support;

use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;

/**
 * Who counts as a member of the CURRENT school. Everything that signs someone in, resets a
 * password or issues a token goes through here, so "has an account" never means "may enter".
 */
final class SchoolMembers
{
    public static function isActiveMember(User $user): bool
    {
        return SchoolMembership::query()->where('user_id', $user->id)->where('status', 'active')->exists();
    }

    public static function findByIdentifier(LoginIdentifier $identifier): ?User
    {
        $user = User::query()->where($identifier->isPhone() ? 'phone' : 'email', $identifier->value)->first();

        return $user !== null && self::isActiveMember($user) ? $user : null;
    }
}
