<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Exceptions;

use RuntimeException;

/**
 * Tenant-owned data was touched with no tenant set. Tenancy fails closed: it never
 * falls back to "all tenants".
 */
final class NoTenantContext extends RuntimeException
{
    public static function make(): self
    {
        return new self('No tenant context is set. Wrap the work in Tenancy::run() or resolve the tenant first.');
    }
}
