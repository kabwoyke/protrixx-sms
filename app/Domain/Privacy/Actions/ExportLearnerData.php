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
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Platform\SupportSession;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\Gate;

/**
 * Everything the school holds about one learner, for the family or the learner to receive. It
 * includes the medical note, so support sessions may not run it. Files are listed by name; the
 * school hands over the files themselves from the learner's page.
 */
final class ExportLearnerData
{
    public function __construct(private readonly RecordAudit $audit, private readonly LearnerResults $results) {}

    /** @return array<string, mixed> */
    public function handle(Learner $learner): array
    {
        Gate::authorize(PermissionCatalogue::DSR_MANAGE);
        SupportSession::forbid();

        $learner->load(['guardianLinks.guardian', 'medicalNote']);
        $enrolments = Enrolment::query()->with(['classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])->where('learner_id', $learner->id)->get();
        $history = LearnerStatusHistory::query()->with(['fromClass.level', 'fromClass.stream', 'toClass.level', 'toClass.stream'])->where('learner_id', $learner->id)->orderBy('created_at')->get();

        $data = [
            'learner' => [
                ...$learner->only(['admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'upi', 'knec_assessment_no', 'birth_certificate_no', 'county', 'special_needs', 'previous_school', 'status']),
                'date_of_birth' => $learner->date_of_birth->toDateString(),
                'admitted_on' => $learner->admitted_on?->toDateString(),
                'photo_on_file' => $learner->photo_path !== null,
            ],
            'medical_alerts' => $learner->medicalNote?->alerts,
            'guardians' => $learner->guardianLinks->map(fn ($link): array => [
                ...$link->guardian->only(['name', 'phone', 'email', 'preferred_language']),
                ...$link->only(['relationship', 'is_primary_payer', 'is_emergency_contact']),
            ])->all(),
            'classes' => $enrolments->map(fn (Enrolment $e): array => [
                'year' => $e->classGroup->academicYear->year,
                'class' => $e->classGroup->displayName(),
                'status' => $e->status,
                'from' => $e->started_on->toDateString(),
                'to' => $e->ended_on?->toDateString(),
            ])->all(),
            'history' => $history->map(fn (LearnerStatusHistory $h): array => [
                'date' => $h->effective_on->toDateString(),
                'action' => $h->action,
                'from' => $h->fromClass?->displayName(),
                'to' => $h->toClass?->displayName(),
                'note' => $h->note,
            ])->all(),
            'subject_choices' => SubjectSelection::query()->with(['subjects', 'combination'])->where('learner_id', $learner->id)->orderBy('chosen_on')->orderBy('id')->get()->map(fn (SubjectSelection $s): array => [
                'combination' => $s->combination?->name,
                'subjects' => $s->subjects->pluck('name')->all(),
                'from' => $s->chosen_on->toDateString(),
                'to' => $s->ended_on?->toDateString(),
                'reason' => $s->reason,
            ])->all(),
            'assessments' => $this->results->export($learner->id),
            ...$this->results->exportRecords($learner->id),
            'report_cards' => Report::query()->where('learner_id', $learner->id)->orderBy('id')->get()->map(fn (Report $r): array => [
                'status' => $r->status->value,
                'head_teacher_remark' => $r->head_remark,
                'signed_at' => $r->signed_at?->toIso8601String(),
                'published_at' => $r->published_at?->toIso8601String(),
                'contents' => $r->snapshot,
            ])->all(),
            'consents' => Consent::query()->where('learner_id', $learner->id)->orderBy('created_at')->get()->map(fn (Consent $c): array => [
                'purpose' => $c->purpose->value,
                'given_on' => $c->given_on->toDateString(),
                'withdrawn_at' => $c->withdrawn_at?->toIso8601String(),
            ])->all(),
            'documents' => LearnerDocument::query()->where('learner_id', $learner->id)->get()->map(fn (LearnerDocument $d): array => $d->only(['type', 'original_name']))->all(),
            'admission_applications' => AdmissionApplication::query()->where('learner_id', $learner->id)->get()->map(fn (AdmissionApplication $a): array => [
                ...$a->only(['guardian_name', 'guardian_phone', 'guardian_email', 'previous_school', 'pathway', 'subject_combination', 'interview_notes', 'decision_note']),
                'applied_on' => $a->applied_on->toDateString(),
            ])->all(),
        ];

        $this->audit->handle('learner.data_exported', $learner);

        return $data;
    }
}
