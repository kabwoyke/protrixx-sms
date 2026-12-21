<?php

declare(strict_types=1);

namespace App\Domain\Privacy\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Consent\Models\Consent;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\Models\LearnerMedicalNote;
use App\Domain\Platform\SupportSession;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The one sanctioned hard delete of a learner. It needs an open erasure request and the admission
 * number typed back, and removes the record, everything hanging off it, the stored files and any
 * guardian no other learner needs. The audit trail stays: it is append-only and its values were
 * redacted when written. The request remains as proof that erasure was carried out.
 *
 * The school must first decide no law obliges it to keep the record (retention periods are not
 * yet supplied: see OPEN-QUESTIONS).
 */
final class EraseLearner
{
    public function __construct(private readonly RecordAudit $audit, private readonly LearnerResults $results) {}

    /**
     * @throws ValidationException
     */
    public function handle(DataSubjectRequest $request, string $confirmation): void
    {
        Gate::authorize(PermissionCatalogue::DSR_MANAGE);
        SupportSession::forbid();

        $files = DB::transaction(function () use ($request, $confirmation): array {
            $request = DataSubjectRequest::query()->lockForUpdate()->findOrFail($request->id);
            CloseDataRequest::mustBeOpen($request);
            abort_unless($request->type === RequestType::Erase, 422);

            $learner = Learner::withTrashed()->lockForUpdate()->findOrFail($request->learner_id);
            if (trim($confirmation) !== $learner->admission_no) {
                throw ValidationException::withMessages(['confirmation' => __('ui.privacy.wrong_confirmation')]);
            }

            $id = $learner->id;
            $files = LearnerDocument::query()->where('learner_id', $id)->pluck('path')->all();
            if ($learner->photo_path !== null) {
                $files[] = $learner->photo_path;
            }
            array_push($files, ...Report::query()->where('learner_id', $id)->whereNotNull('file_path')->pluck('file_path')->all());
            $guardians = LearnerGuardian::query()->where('learner_id', $id)->pluck('guardian_id')->all();

            LearnerMedicalNote::query()->where('learner_id', $id)->delete();
            LearnerDocument::query()->where('learner_id', $id)->delete();
            Consent::query()->where('learner_id', $id)->delete();
            LearnerGuardian::query()->where('learner_id', $id)->delete();
            Enrolment::query()->where('learner_id', $id)->delete();
            SubjectSelection::query()->where('learner_id', $id)->delete();
            Report::query()->where('learner_id', $id)->delete();
            $this->results->erase($id);
            AdmissionApplication::query()->where('learner_id', $id)->delete();
            ImportRow::query()->where('learner_id', $id)->update(['learner_id' => null, 'guardian_id' => null, 'data' => null]);
            $this->deleteHistory($id);
            Learner::withTrashed()->whereKey($id)->forceDelete();

            $needed = LearnerGuardian::query()->whereIn('guardian_id', $guardians)->pluck('guardian_id')->all();
            $consented = Consent::query()->whereIn('guardian_id', $guardians)->pluck('guardian_id')->all();
            Guardian::withTrashed()->whereKey(array_diff($guardians, $needed, $consented))->forceDelete();

            // Every request about this learner loses its free text; this one records the erasure.
            DataSubjectRequest::query()->where('learner_id', $id)->update(['requested_by' => null, 'note' => null]);
            $request->refresh()->fill(['status' => 'completed', 'closed_at' => now(), 'handled_by_user_id' => Auth::id()])->save();
            $this->audit->handle('learner.erased', $request);

            return $files;
        });

        // After commit: a rolled-back erasure must not have lost the files.
        Storage::disk('local')->delete($files);
    }

    /** History is append-only; its delete trigger lets erasure through when the connection says so. */
    private function deleteHistory(string $learnerId): void
    {
        DB::statement('SET @protrixx_erasure = 1');

        try {
            LearnerStatusHistory::query()->where('learner_id', $learnerId)->delete();
        } finally {
            DB::statement('SET @protrixx_erasure = 0');
        }
    }
}
