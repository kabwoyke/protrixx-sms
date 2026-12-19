<?php

declare(strict_types=1);

namespace App\Domain\Access\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * A named ability such as "roles:manage". The catalogue is the same for every school (see
 * PermissionCatalogue); which roles hold it is per school.
 */
class Permission extends SpatiePermission
{
    use HasUlids;
}
