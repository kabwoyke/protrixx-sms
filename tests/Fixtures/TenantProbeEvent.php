<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Support\Tenancy\CarriesTenant;

class TenantProbeEvent
{
    use CarriesTenant;

    public function __construct()
    {
        $this->captureTenant();
    }
}
