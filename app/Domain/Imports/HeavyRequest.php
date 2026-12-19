<?php

declare(strict_types=1);

namespace App\Domain\Imports;

/** Imports and exports run inside the request: give that one request the room it needs. */
final class HeavyRequest
{
    private const MEMORY_BYTES = 512 * 1024 * 1024;

    public static function allow(): void
    {
        set_time_limit(180);

        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < self::MEMORY_BYTES) {
            ini_set('memory_limit', (string) self::MEMORY_BYTES);
        }
    }
}
