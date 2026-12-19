<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Domain\Platform\Models\SchoolMembership;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantAware;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Reference for a tenant-aware job: the school is captured when the job is dispatched and restored
 * when it runs. It counts the school's memberships under a school-prefixed cache key.
 */
class TenantJobProbe implements ShouldQueue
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
        Cache::put(Tenancy::cacheKey('membership-count'), SchoolMembership::query()->count());
    }
}
