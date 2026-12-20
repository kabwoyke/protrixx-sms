<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Imports\LearnerColumns;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Support\Facades\Gate;

/**
 * The register as rows. "full" has the same columns as the import template, for the school's own
 * use. "nemis" is a STUB: the official NEMIS upload layout has not been supplied, so it holds the
 * identifiers a school is likely to need and must be checked before use. Photos and medical notes
 * are never exported. Every export is recorded.
 */
final class ExportLearners
{
    public const NEMIS_STUB = ['upi', 'birth_certificate_no', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'county', 'class'];

    public function __construct(private readonly VisibleLearners $visible, private readonly RecordAudit $audit) {}

    /** @return list<list<string>> the header row first */
    public function handle(string $format): array
    {
        Gate::authorize(PermissionCatalogue::LEARNERS_VIEW);
        Gate::authorize(PermissionCatalogue::IMPORTS_RUN);
        HeavyRequest::allow();

        $columns = $format === 'nemis' ? self::NEMIS_STUB : LearnerColumns::ALL;
        $learners = $this->visible->query()->where('status', 'active')->whereNull('processing_restricted_at')->with(['guardianLinks.guardian'])->orderBy('admission_no')->get();

        $classes = [];
        foreach (Enrolment::query()->with(['classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])->where('status', 'active')->get()
            ->sortBy(fn (Enrolment $e): int => $e->classGroup->academicYear->year) as $enrolment) {
            $classes[$enrolment->learner_id] = $enrolment->classGroup->displayName();
        }

        $rows = [$columns];
        foreach ($learners as $learner) {
            $link = $learner->guardianLinks->sortByDesc('is_primary_payer')->first();
            $values = [
                ...$learner->only(['admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'upi', 'knec_assessment_no', 'birth_certificate_no', 'county', 'previous_school']),
                'date_of_birth' => $learner->date_of_birth->toDateString(),
                'class' => $classes[$learner->id] ?? '',
                'guardian_name' => $link?->guardian?->name,
                'guardian_phone' => $link?->guardian?->phone,
                'guardian_email' => $link?->guardian?->email,
                'guardian_relationship' => $link?->relationship,
            ];
            $rows[] = array_map(fn (string $column): string => (string) ($values[$column] ?? ''), $columns);
        }

        $this->audit->handle('learners.exported', null, null, ['format' => $format, 'learners' => count($rows) - 1]);

        return $rows;
    }
}
