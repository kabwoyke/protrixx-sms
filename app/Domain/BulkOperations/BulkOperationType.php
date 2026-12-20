<?php

declare(strict_types=1);

namespace App\Domain\BulkOperations;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Classes\Actions\RunRollover;
use App\Domain\Imports\Actions\CommitLearnerImport;
use App\Domain\Imports\Models\ImportBatch;

/** The kinds of work that run in the background: what each needs and what it does. */
enum BulkOperationType: string
{
    case Rollover = 'rollover';
    case ImportCommit = 'import_commit';

    public function ability(): string
    {
        return match ($this) {
            self::Rollover => PermissionCatalogue::LIFECYCLE_MANAGE,
            self::ImportCommit => PermissionCatalogue::IMPORTS_RUN,
        };
    }

    /**
     * Runs the action, which authorizes and records its own audit entry.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, int>
     */
    public function run(array $input): array
    {
        return match ($this) {
            self::Rollover => app(RunRollover::class)->handle($input['from'], $input['to'], $input['effective_on'], $input['exceptions']),
            self::ImportCommit => ['imported' => app(CommitLearnerImport::class)->handle(ImportBatch::query()->whereKey($input['batch'])->firstOrFail())],
        };
    }
}
