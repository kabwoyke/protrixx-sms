<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\Schema;

it('finds the models it is meant to check', function (): void {
    expect(appModels())->toContain(SchoolMembership::class, Tenant::class);
});

/**
 * Models whose tenant_id is nullable by design use the tenant read scope directly. Adding one is a
 * reviewed decision with a reason.
 */
const NULLABLE_TENANT_MODELS = [
    AuditLog::class => 'Platform-level audit rows have no school; reads are still scoped, and platform reads go through CrossTenant.',
];

it('requires BelongsToTenant on every model whose table has tenant_id, and only those', function (): void {
    $problems = [];

    foreach (appModels() as $class) {
        if (array_key_exists($class, NULLABLE_TENANT_MODELS)) {
            if (! (new $class)->hasGlobalScope(TenantScope::class)) {
                $problems[] = "{$class}: nullable-tenant model must register TenantScope";
            }

            continue;
        }

        $table = (new $class)->getTable();
        $hasColumn = Schema::hasColumn($table, 'tenant_id');
        $usesTrait = in_array(BelongsToTenant::class, class_uses_recursive($class), true);

        if ($hasColumn && ! $usesTrait) {
            $problems[] = "{$class}: table {$table} has tenant_id but the model lacks BelongsToTenant";
        }

        if ($usesTrait && ! $hasColumn) {
            $problems[] = "{$class}: uses BelongsToTenant but table {$table} has no tenant_id";
        }
    }

    expect($problems)->toBe([]);
});

it('keeps raw SQL and scope-bypassing calls out of application code', function (): void {
    $forbidden = '/withoutGlobalScopes?\s*\(|withoutTenancy|DB::(table|raw|select|statement|unprepared|insert|update|delete|connection)\s*\(|->(whereRaw|orWhereRaw|selectRaw|orderByRaw|havingRaw|groupByRaw|fromRaw|joinRaw)\s*\(/';

    // Reviewed places that may use them: add a path here only with a reviewer's sign-off.
    // EraseLearner sets the session variable that lets data-subject erasure past the append-only
    // trigger on learner_status_history; its queries stay tenant-scoped Eloquent.
    $reviewed = [str_replace('\\', '/', app_path('Domain/Privacy/Actions/EraseLearner.php'))];

    $offenders = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if ($file->getExtension() !== 'php' || str_contains($path, '/app/Support/Tenancy/') || in_array($path, $reviewed, true)) {
            continue;
        }

        foreach (file($path) ?: [] as $number => $line) {
            if (preg_match($forbidden, $line) === 1) {
                $offenders[] = basename($path).':'.($number + 1).' '.trim($line);
            }
        }
    }

    expect($offenders)->toBe([]);
});
