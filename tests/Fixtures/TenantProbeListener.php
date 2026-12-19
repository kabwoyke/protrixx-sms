<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantAwareListener;

class TenantProbeListener extends TenantAwareListener
{
    /** @var list<string|null> */
    public static array $seen = [];

    public function handle(TenantProbeEvent $event): void
    {
        self::$seen[] = Tenancy::current();
    }
}
