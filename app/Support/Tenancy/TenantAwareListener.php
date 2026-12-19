<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Base class for a queued listener whose event uses CarriesTenant. The listener runs as the
 * event's school, and does not run at all if that school is missing, suspended or gone.
 */
abstract class TenantAwareListener implements ShouldQueue
{
    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RestoreTenantContext];
    }
}
