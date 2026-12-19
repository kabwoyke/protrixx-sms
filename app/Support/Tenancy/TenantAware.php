<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

/**
 * Put this on queued jobs and queued notifications that touch tenant data. Call captureTenant()
 * in the constructor (it must run while the tenant is set); the worker then restores that tenant
 * before the work runs and fails it if the tenant is missing, suspended or gone.
 *
 * Queued LISTENERS use TenantAwareListener instead, and their events use CarriesTenant.
 * If a class defines its own middleware(), merge tenantMiddleware() into it.
 */
trait TenantAware
{
    use CarriesTenant;

    /**
     * @return list<object>
     */
    public function tenantMiddleware(): array
    {
        return [new RestoreTenantContext];
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return $this->tenantMiddleware();
    }
}
