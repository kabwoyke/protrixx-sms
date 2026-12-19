<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Platform\Models\Tenant;
use Closure;
use Illuminate\Support\Str;

/**
 * For Artisan commands that act on one school. Resolves a school by slug or id, refuses an
 * unknown or suspended one, and runs the work inside that school's context.
 */
trait RunsInTenant
{
    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn|null null when the school is unknown or suspended
     */
    protected function runInTenant(string $slugOrId, Closure $callback): mixed
    {
        $tenant = Tenant::query()
            ->where('slug', $slugOrId)
            ->when(Str::isUlid($slugOrId), fn ($query) => $query->orWhere('id', $slugOrId))
            ->first();

        if ($tenant === null) {
            $this->components->error("No school matches \"{$slugOrId}\".");

            return null;
        }

        if (! $tenant->isActive()) {
            $this->components->error("School \"{$tenant->slug}\" is suspended.");

            return null;
        }

        return Tenancy::run($tenant->id, $callback);
    }
}
