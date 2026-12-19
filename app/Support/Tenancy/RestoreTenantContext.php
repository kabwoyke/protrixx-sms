<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use Closure;

/**
 * Queue middleware for jobs, queued notifications and queued listeners. It finds the school the
 * work was dispatched for and restores it. Fails closed: no tenant id, a deleted school or a
 * suspended school means the work does not run.
 */
final class RestoreTenantContext
{
    public function handle(object $job, Closure $next): mixed
    {
        $tenantId = $this->tenantIdFrom($job);

        if ($tenantId === null || ! Tenant::query()->whereKey($tenantId)->where('status', 'active')->exists()) {
            throw NoTenantContext::make();
        }

        return Tenancy::run($tenantId, fn (): mixed => $next($job));
    }

    private function tenantIdFrom(object $job): ?string
    {
        // A plain job carries it; a queued notification wraps the notification; a queued
        // listener wraps the event as its first argument.
        $carriers = [$job, $job->notification ?? null, ($job->data ?? [])[0] ?? null];

        foreach ($carriers as $carrier) {
            $id = is_object($carrier) ? ($carrier->tenantId ?? null) : null;

            if (is_string($id) && $id !== '') {
                return $id;
            }
        }

        return null;
    }
}
