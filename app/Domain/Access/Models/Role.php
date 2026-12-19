<?php

declare(strict_types=1);

namespace App\Domain\Access\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A school's role. Tenant-scoped, so one school can never see or edit another's roles.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $name
 * @property string|null $template_key
 */
class Role extends SpatieRole
{
    use BelongsToTenant;
    use HasUlids;
}
