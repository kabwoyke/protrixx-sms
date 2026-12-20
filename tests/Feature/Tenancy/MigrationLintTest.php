<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tables in this project's own database only. A shared MySQL server holds other databases too,
 * and getTableListing() without a schema returns all of them.
 *
 * @return list<string>
 */
function projectTables(): array
{
    return Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false);
}

/**
 * Tables with no tenant_id. Adding one is a reviewed decision with a one-line reason.
 */
const GLOBAL_TABLES = [
    'migrations' => 'Laravel framework bookkeeping.',
    'catalogue_subjects' => 'Curriculum reference data, the same for every school; written only by curriculum:load.',
    'catalogue_strands' => 'Curriculum reference data, the same for every school; written only by curriculum:load.',
    'catalogue_sub_strands' => 'Curriculum reference data, the same for every school; written only by curriculum:load.',
    'catalogue_outcomes' => 'Curriculum reference data, the same for every school; written only by curriculum:load.',
    'tenants' => 'Root of tenancy: this table defines the tenants.',
    'organizations' => 'School groups sit above tenancy; a tenant points at its organization.',
    'permissions' => 'The catalogue of abilities is the same for every school; what a role holds is per school.',
    'role_has_permissions' => 'Pivot reachable only through a tenant-scoped Role; it has no data of its own.',
    'otp_codes' => 'SMS one-time codes identify a person by phone, not a school. Hashed, short-lived, pruned.',
    'user_two_factors' => 'TOTP enrolment belongs to the global user. Encrypted at rest.',
    'platform_admins' => 'Protrixx staff, not school users. They own no school data; the console reads schools through reviewed paths.',
    'users' => 'Global identity. School membership gets a tenant_id table in Phase 1.',
    'password_reset_tokens' => 'Auth plumbing keyed by email.',
    'sessions' => 'Framework session storage keyed by session id and user.',
    'cache' => 'Framework cache storage. Keys are tenant-prefixed by Tenancy::cacheKey().',
    'cache_locks' => 'Framework cache locks.',
    'jobs' => 'Framework queue storage. Payloads carry the tenant through Context and TenantAware.',
    'job_batches' => 'Framework queue bookkeeping.',
    'failed_jobs' => 'Framework queue failures. Payloads carry the tenant through Context.',
];

/**
 * Tables whose tenant_id is deliberately nullable (rows that belong to no school). They still
 * need a tenant-leading index, and their model must keep the tenant read scope.
 */
const NULLABLE_TENANT_TABLES = [
    'audit_logs' => 'Platform-level actions (console sign-in, creating a school) belong to no school. Not a foreign key, so a trail outlives a removed school.',
];

/**
 * What is wrong with a tenant-owned table's shape. Empty means it is fine.
 *
 * @param  list<array<string, mixed>>  $columns
 * @param  list<array<string, mixed>>  $indexes
 * @param  list<array<string, mixed>>  $foreignKeys
 * @return list<string>
 */
function tenantTableProblems(array $columns, array $indexes, array $foreignKeys): array
{
    $problems = [];

    $tenantColumn = collect($columns)->firstWhere('name', 'tenant_id');
    if ($tenantColumn === null) {
        return ['has no tenant_id column (add it, or put the table on the global allowlist with a reason)'];
    }

    if ($tenantColumn['nullable'] === true) {
        $problems[] = 'tenant_id must be NOT NULL';
    }

    if (! collect($indexes)->contains(fn (array $index): bool => ($index['columns'][0] ?? null) === 'tenant_id')) {
        $problems[] = 'needs an index that starts with tenant_id';
    }

    if (! collect($foreignKeys)->contains(fn (array $fk): bool => $fk['columns'] === ['tenant_id'] && $fk['foreign_table'] === 'tenants')) {
        $problems[] = 'tenant_id must be a foreign key to tenants.id';
    }

    return $problems;
}

it('gives every non-global table a NOT NULL tenant_id, a tenant-leading index and a foreign key', function (): void {
    $report = [];

    foreach (projectTables() as $table) {
        if (array_key_exists($table, GLOBAL_TABLES) || array_key_exists($table, NULLABLE_TENANT_TABLES)) {
            continue;
        }

        $problems = tenantTableProblems(Schema::getColumns($table), Schema::getIndexes($table), Schema::getForeignKeys($table));

        if ($problems !== []) {
            $report[$table] = $problems;
        }
    }

    expect($report)->toBe([]);
});

it('keeps nullable-tenant tables to a tenant column that is nullable with a tenant-leading index', function (): void {
    foreach (array_keys(NULLABLE_TENANT_TABLES) as $table) {
        $column = collect(Schema::getColumns($table))->firstWhere('name', 'tenant_id');

        expect($column)->not->toBeNull("{$table} lost its tenant_id")
            ->and($column['nullable'])->toBeTrue()
            ->and(collect(Schema::getIndexes($table))->contains(fn (array $i): bool => ($i['columns'][0] ?? null) === 'tenant_id'))->toBeTrue("{$table} needs a tenant-leading index");
    }
});

it('keeps the global allowlist free of tables that no longer exist', function (): void {
    $existing = projectTables();

    expect(array_values(array_diff(array_keys(GLOBAL_TABLES), $existing)))->toBe([]);
});

it('does not allowlist a table that already has a tenant_id', function (): void {
    foreach (array_keys(GLOBAL_TABLES) as $table) {
        expect(Schema::hasColumn($table, 'tenant_id'))->toBeFalse("{$table} has tenant_id but is allowlisted as global");
    }
});

describe('the lint rules themselves', function (): void {
    $good = [
        'columns' => [['name' => 'id', 'nullable' => false], ['name' => 'tenant_id', 'nullable' => false]],
        'indexes' => [['columns' => ['tenant_id', 'title'], 'unique' => true]],
        'fks' => [['columns' => ['tenant_id'], 'foreign_table' => 'tenants']],
    ];

    it('accepts a correct tenant table', function () use ($good): void {
        expect(tenantTableProblems($good['columns'], $good['indexes'], $good['fks']))->toBe([]);
    });

    it('flags a missing tenant_id', function () use ($good): void {
        expect(tenantTableProblems([['name' => 'id', 'nullable' => false]], $good['indexes'], $good['fks']))->toHaveCount(1);
    });

    it('flags a nullable tenant_id', function () use ($good): void {
        $columns = [['name' => 'tenant_id', 'nullable' => true]];

        expect(tenantTableProblems($columns, $good['indexes'], $good['fks']))->toContain('tenant_id must be NOT NULL');
    });

    it('flags an index that does not lead with tenant_id', function () use ($good): void {
        $indexes = [['columns' => ['title', 'tenant_id'], 'unique' => true]];

        expect(tenantTableProblems($good['columns'], $indexes, $good['fks']))->toContain('needs an index that starts with tenant_id');
    });

    it('flags a missing foreign key', function () use ($good): void {
        expect(tenantTableProblems($good['columns'], $good['indexes'], []))->toContain('tenant_id must be a foreign key to tenants.id');
    });
});
