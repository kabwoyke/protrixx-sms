<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

/**
 * Remembers which school a value object belongs to. Use it on events and on anything else that
 * crosses a queue boundary. Call captureTenant() in the constructor, while the tenant is set.
 */
trait CarriesTenant
{
    public ?string $tenantId = null;

    public function captureTenant(): void
    {
        $this->tenantId = Tenancy::id();
    }
}
