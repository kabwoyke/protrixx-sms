<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use Closure;

/**
 * Queue job middleware for jobs using TenantAware. Fails closed: no tenant id, or a tenant that
 * has been deleted, means the job does not run.
 */
final class RestoreTenantContext
{
    public function handle(object $job, Closure $next): mixed
    {
        $tenantId = $job->tenantId ?? null;

        if (! is_string($tenantId) || $tenantId === '' || ! Tenant::query()->whereKey($tenantId)->exists()) {
            throw NoTenantContext::make();
        }

        return Tenancy::run($tenantId, fn (): mixed => $next($job));
    }
}
