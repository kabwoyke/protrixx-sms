<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\Tenancy;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * An API token for one school. Tenant-scoped, so a token issued for school A is simply not found
 * when it is presented on school B's host.
 */
class PersonalAccessToken extends SanctumToken
{
    use BelongsToTenant;

    /**
     * With no school set (for example the central domain) no token can be valid, so answer
     * "not found" and let the request become a clean 401 instead of a tenancy error.
     *
     * @param  string  $token
     * @return static|null
     */
    public static function findToken($token)
    {
        return Tenancy::check() ? parent::findToken($token) : null;
    }
}
