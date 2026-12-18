<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\Tenancy\Exceptions\NoTenantContext;
use Closure;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The current tenant (school). Held in Laravel's Context so it appears in every log line and
 * follows queued jobs. Everything that reads tenant data goes through id(), which throws
 * instead of returning null.
 */
final class Tenancy
{
    private const CONTEXT_KEY = 'tenant_id';

    public static function current(): ?string
    {
        $value = Context::get(self::CONTEXT_KEY);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function id(): string
    {
        return self::current() ?? throw NoTenantContext::make();
    }

    public static function check(): bool
    {
        return self::current() !== null;
    }

    public static function set(string $tenantId): void
    {
        // Tenant ids end up in cache keys and file paths, so only well-formed ULIDs are accepted.
        if (! Str::isUlid($tenantId)) {
            throw new InvalidArgumentException('A tenant id must be a ULID.');
        }

        Context::add(self::CONTEXT_KEY, $tenantId);
    }

    public static function clear(): void
    {
        Context::forget(self::CONTEXT_KEY);
    }

    /**
     * Run work as a tenant and put the previous context back afterwards, even on failure.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function run(string $tenantId, Closure $callback): mixed
    {
        $previous = self::current();
        self::set($tenantId);

        try {
            return $callback();
        } finally {
            $previous === null ? self::clear() : self::set($previous);
        }
    }

    /** Tenant-prefixed cache key. */
    public static function cacheKey(string $key): string
    {
        return 'tenant:'.self::id().':'.$key;
    }

    /** Tenant-prefixed storage path. Rejects traversal. */
    public static function path(string $path): string
    {
        $segments = array_filter(explode('/', str_replace('\\', '/', $path)), fn (string $segment): bool => $segment !== '');

        if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
            throw new InvalidArgumentException('Path traversal is not allowed in tenant paths.');
        }

        return 'tenants/'.self::id().'/'.implode('/', $segments);
    }
}
