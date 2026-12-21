<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Consent\Models\Consent;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\Models\LearnerMedicalNote;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Undoes a mistaken import by removing what it created, so a corrected file can be imported. It
 * refuses, and removes nothing, once any of those learners has been worked on: these rows are
 * deleted for good, which is only safe for records nobody has touched.
 */
final class RollbackImport
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(ImportBatch $batch): void
    {
        Gate::authorize(PermissionCatalogue::IMPORTS_RUN);
        HeavyRequest::allow();

        DB::transaction(function () use ($batch): void {
            $batch = ImportBatch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($batch->status !== 'imported') {
                throw ValidationException::withMessages(['batch' => __('ui.imports.not_imported')]);
            }

            $rows = ImportRow::query()->where('import_batch_id', $batch->id)->whereNotNull('learner_id')->get(['learner_id', 'guardian_id']);
            $ids = $rows->pluck('learner_id')->all();

            if ($this->touched($ids)) {
                throw ValidationException::withMessages(['batch' => __('ui.imports.in_use')]);
            }

            LearnerGuardian::query()->whereIn('learner_id', $ids)->delete();
            Enrolment::query()->whereIn('learner_id', $ids)->delete();
            Learner::withTrashed()->whereKey($ids)->forceDelete();

            // A guardian this import created goes too, unless another learner now depends on them.
            $created = $rows->pluck('guardian_id')->filter()->all();
            $stillUsed = LearnerGuardian::query()->whereIn('guardian_id', $created)->pluck('guardian_id')->all();
            $consented = Consent::query()->whereIn('guardian_id', $created)->pluck('guardian_id')->all();
            Guardian::withTrashed()->whereKey(array_diff($created, $stillUsed, $consented))->forceDelete();

            $batch->fill(['status' => 'rolled_back', 'rolled_back_at' => now()])->save();
            $this->audit->handle('import.rolled_back', $batch, null, ['learners' => count($ids)]);
        });
    }

    /** @param array<int, mixed> $ids */
    private function touched(array $ids): bool
    {
        return Learner::withTrashed()->whereKey($ids)->where(fn ($q) => $q->whereColumn('updated_at', '>', 'created_at')->orWhereNotNull('deleted_at'))->exists()
            || LearnerStatusHistory::query()->whereIn('learner_id', $ids)->exists()
            || Consent::query()->whereIn('learner_id', $ids)->exists()
            || SubjectSelection::query()->whereIn('learner_id', $ids)->exists()
            || app(LearnerResults::class)->exists(collect($ids))
            || Report::query()->whereIn('learner_id', $ids)->exists()
            || LearnerDocument::query()->whereIn('learner_id', $ids)->exists()
            || LearnerMedicalNote::query()->whereIn('learner_id', $ids)->exists()
            || DataSubjectRequest::query()->whereIn('learner_id', $ids)->exists()
            || AdmissionApplication::query()->whereIn('learner_id', $ids)->exists()
            || LearnerGuardian::query()->whereIn('learner_id', $ids)->whereColumn('updated_at', '>', 'created_at')->exists()
            // More links than linked learners means someone added a second guardian.
            || LearnerGuardian::query()->whereIn('learner_id', $ids)->count() > LearnerGuardian::query()->whereIn('learner_id', $ids)->distinct()->count('learner_id');
    }
}
