<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\ArchiveBatch;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Audit\Actions\RecordAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Removes everything one file brought in, so a corrected one can be imported. */
final class RollbackArchiveImport
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @throws ValidationException */
    public function handle(ArchiveBatch $batch): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        DB::transaction(function () use ($batch): void {
            $batch = ArchiveBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($batch->rolled_back_at !== null) {
                throw ValidationException::withMessages(['batch' => __('ui.archive.errors.rolled_back')]);
            }

            $removed = ArchiveResult::query()->where('archive_batch_id', $batch->id)->delete();
            $batch->fill(['rolled_back_at' => now()])->save();
            $this->audit->handle('archive.rolled_back', $batch, null, ['rows' => $removed]);
        });
    }
}
