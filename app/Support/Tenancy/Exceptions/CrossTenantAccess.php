<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Exceptions;

use RuntimeException;

/**
 * Something tried to write a row for, or move a row to, a tenant other than the current one.
 */
final class CrossTenantAccess extends RuntimeException
{
    public static function onCreate(string $model): self
    {
        return new self("Refusing to create {$model} for a tenant other than the current one.");
    }

    public static function onUpdate(string $model): self
    {
        return new self("Refusing to change the tenant of {$model}. A row never moves between tenants.");
    }
}
