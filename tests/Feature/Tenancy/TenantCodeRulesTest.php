<?php

declare(strict_types=1);

use App\Domain\Platform\Models\TenancyProbe;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * @return list<class-string<Model>>
 */
function appModels(): array
{
    $models = [];
    $root = app_path();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen($root) + 1, -4));
        $class = 'App\\'.$relative;

        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $models[] = $class;
        }
    }

    return $models;
}

it('finds the models it is meant to check', function (): void {
    expect(appModels())->toContain(TenancyProbe::class, Tenant::class);
});

it('requires BelongsToTenant on every model whose table has tenant_id, and only those', function (): void {
    $problems = [];

    foreach (appModels() as $class) {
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

    // Reviewed places that may use them. Empty on purpose: add a path here only with a reviewer's sign-off.
    $reviewed = [];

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
