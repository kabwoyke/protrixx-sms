<?php

declare(strict_types=1);

namespace App\Domain\Platform\Jobs;

use App\Domain\Platform\Models\TenancyProbe;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantAware;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Phase 0 harness and the reference for a tenant-aware job: the tenant is captured when the job
 * is dispatched and restored when it runs. Removed in Phase 1 with the probe model.
 */
class CountProbes implements ShouldQueue
{
    use Queueable;
    use TenantAware;

    public function __construct(bool $captureTenant = true)
    {
        if ($captureTenant) {
            $this->captureTenant();
        }
    }

    public function handle(): void
    {
        Cache::put(Tenancy::cacheKey('probe-count'), TenancyProbe::query()->count());
    }
}
