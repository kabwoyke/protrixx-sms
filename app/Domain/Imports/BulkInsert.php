<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;

/**
 * Inserts many rows of one tenant-owned model in a few statements. Model events (and so per-row
 * audit and the automatic tenant id) do not run: the school is set here, and the caller records
 * one audit entry for the whole batch. Casts are applied. Every row must set the same attributes.
 */
final class BulkInsert
{
    private const CHUNK = 500;

    /**
     * @param  class-string<Model>  $model
     * @param  list<array<string, mixed>>  $rows  each may carry its own "id"
     */
    public static function into(string $model, array $rows): void
    {
        $tenantId = Tenancy::id();
        $now = now()->format('Y-m-d H:i:s');

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            $prepared = [];
            foreach ($chunk as $row) {
                $instance = (new $model)->forceFill($row);
                $prepared[] = [...$instance->getAttributes(), 'id' => $row['id'] ?? $instance->newUniqueId(), 'tenant_id' => $tenantId, 'created_at' => $now, 'updated_at' => $now];
            }
            $model::query()->insert($prepared);
        }
    }
}
