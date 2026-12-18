<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stand-in for the Phase 1 tenant resolver (subdomain or token): sets the tenant from a test header.
 */
class SetTestTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        Tenancy::set((string) $request->header('X-Test-Tenant'));

        return $next($request);
    }
}
