<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Imports\BulkInsert;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Imports\LearnerRowChecker;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Learners\Actions\GenerateAdmissionNumber;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Support\Time\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Imports the good rows of a checked batch, all or nothing. Rows are checked again first, because
 * the register may have changed since the dry run; rows with errors are left in the report.
 */
final class CommitLearnerImport
{
    public function __construct(private readonly GenerateAdmissionNumber $numbers, private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(ImportBatch $batch): int
    {
        Gate::authorize(PermissionCatalogue::IMPORTS_RUN);
        HeavyRequest::allow();

        return DB::transaction(function () use ($batch): int {
            $batch = ImportBatch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($batch->status !== 'checked') {
                throw ValidationException::withMessages(['batch' => __('ui.imports.not_checked')]);
            }

            $checker = new LearnerRowChecker($batch->academic_year_id);
            $accepted = [];
            foreach (ImportRow::query()->where('import_batch_id', $batch->id)->whereNull('errors')->orderBy('row_number')->get() as $row) {
                $result = $checker->check($row->data ?? []);
                if ($result['errors'] !== []) {
                    $row->fill(['errors' => $result['errors']])->save();

                    continue;
                }
                $accepted[] = [$row, $result['data'], $result['class']];
            }

            if ($accepted === []) {
                throw ValidationException::withMessages(['batch' => __('ui.imports.nothing_to_import')]);
            }

            $count = $this->insert($accepted, $checker);

            $batch->fill([
                'status' => 'imported', 'imported_rows' => $count, 'imported_at' => now(),
                'error_rows' => ImportRow::query()->where('import_batch_id', $batch->id)->whereNotNull('errors')->count(),
            ])->save();
            $this->audit->handle('import.committed', $batch, null, ['learners' => $count]);

            return $count;
        });
    }

    /**
     * @param  list<array{0: ImportRow, 1: array<string, string>, 2: ClassGroup|null}>  $accepted
     */
    private function insert(array $accepted, LearnerRowChecker $checker): int
    {
        $today = Clock::display(now())->toDateString();
        $needed = count(array_filter($accepted, fn (array $a): bool => $a[1]['admission_no'] === ''));
        $typed = array_values(array_filter(array_map(fn (array $a): string => $a[1]['admission_no'], $accepted)));
        $numbers = $this->numbers->reserve(CarbonImmutable::now()->year, $needed, $typed);

        $guardianIds = $checker->guardiansByPhone;
        $learners = $guardians = $links = $enrolments = $rows = [];
        $learnerId = new Learner;
        $guardianModel = new Guardian;

        foreach ($accepted as [$row, $data, $class]) {
            $id = $learnerId->newUniqueId();
            $created = null;
            $learners[] = [
                'id' => $id,
                'admission_no' => $data['admission_no'] !== '' ? $data['admission_no'] : array_shift($numbers),
                'first_name' => $data['first_name'], 'middle_name' => $data['middle_name'] ?: null, 'last_name' => $data['last_name'],
                'gender' => $data['gender'], 'date_of_birth' => $data['date_of_birth'], 'upi' => $data['upi'] ?: null,
                'knec_assessment_no' => $data['knec_assessment_no'] ?: null, 'birth_certificate_no' => $data['birth_certificate_no'] ?: null,
                'county' => $data['county'] ?: null, 'previous_school' => $data['previous_school'] ?: null, 'admitted_on' => $today, 'status' => 'active',
            ];

            if ($data['guardian_name'] !== '') {
                $phone = $data['guardian_phone'] ?: null;
                $guardianId = $phone === null ? null : ($guardianIds[$phone] ?? null);
                if ($guardianId === null) {
                    $guardianId = $created = $guardianModel->newUniqueId();
                    $guardians[] = ['id' => $guardianId, 'name' => $data['guardian_name'], 'phone' => $phone, 'email' => mb_strtolower($data['guardian_email']) ?: null, 'preferred_language' => 'en'];
                    if ($phone !== null) {
                        $guardianIds[$phone] = $guardianId;
                    }
                }
                $links[] = ['learner_id' => $id, 'guardian_id' => $guardianId, 'relationship' => $data['guardian_relationship'], 'is_primary_payer' => true, 'is_emergency_contact' => true];
            }

            if ($class !== null) {
                $enrolments[] = ['learner_id' => $id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id, 'status' => 'active', 'started_on' => $today];
            }

            // The row keeps only what a rollback needs; the personal data is dropped.
            $rows[] = ['id' => $row->id, 'import_batch_id' => $row->import_batch_id, 'row_number' => $row->row_number, 'data' => null, 'errors' => null, 'learner_id' => $id, 'guardian_id' => $created];
        }

        BulkInsert::into(Learner::class, $learners);
        BulkInsert::into(Guardian::class, $guardians);
        BulkInsert::into(LearnerGuardian::class, $links);
        BulkInsert::into(Enrolment::class, $enrolments);
        ImportRow::query()->whereKey(array_column($rows, 'id'))->delete();
        BulkInsert::into(ImportRow::class, $rows);

        return count($learners);
    }
}
