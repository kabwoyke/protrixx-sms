<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Exceptions\CrossTenantAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Put this on every model whose table has a tenant_id column. It scopes all queries to the
 * current tenant, fills tenant_id on create, and refuses cross-tenant writes.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $current = Tenancy::id();
            $given = $model->getAttribute('tenant_id');

            if ($given === null) {
                $model->setAttribute('tenant_id', $current);
            } elseif ($given !== $current) {
                throw CrossTenantAccess::onCreate($model::class);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw CrossTenantAccess::onUpdate($model::class);
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
