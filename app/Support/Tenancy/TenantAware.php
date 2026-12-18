<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

/**
 * Put this on queued jobs that touch tenant data. Call captureTenant() in the constructor
 * (it must run while the tenant is set); the worker then restores that tenant before handle()
 * and fails the job if it is missing or no longer exists.
 *
 * If a job defines its own middleware(), merge tenantMiddleware() into it.
 */
trait TenantAware
{
    public ?string $tenantId = null;

    public function captureTenant(): void
    {
        $this->tenantId = Tenancy::id();
    }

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
