<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Imports\HeavyRequest;
use App\Domain\Learners\Models\Learner;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportFiles;
use App\Domain\Reports\ReportSnapshots;
use App\Domain\Reports\ReportStatus;
use App\Domain\Reports\ReportWeights;
use App\Domain\School\Models\Term;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Makes, or remakes, a class's report cards for a term. Remaking takes away signatures, since what
 * was signed has changed. Published reports are left exactly as they are.
 */
final class GenerateReports
{
    public function __construct(
        private readonly ReportSnapshots $snapshots,
        private readonly ReportFiles $files,
        private readonly TenantSettings $settings,
        private readonly RecordAudit $audit,
    ) {}

    /** @throws ValidationException */
    public function handle(ClassGroup $class, Term $term, ?Exam $exam = null): ReportRun
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);
        HeavyRequest::allow();

        return DB::transaction(function () use ($class, $term, $exam): ReportRun {
            $class = ClassGroup::query()->with(['level', 'stream'])->whereKey($class->id)->lockForUpdate()->firstOrFail();
            $term = Term::query()->with('academicYear')->whereKey($term->id)->firstOrFail();
            $exam = $exam === null ? null : Exam::query()->whereKey($exam->id)->firstOrFail();
            $this->check($class, $term, $exam);

            $ids = Enrolment::query()->where('class_group_id', $class->id)
                ->whereDate('started_on', '<=', $term->ends_on)
                ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $term->starts_on))
                ->pluck('learner_id')->unique();
            $learners = Learner::query()->whereIn('id', $ids)->whereNull('processing_restricted_at')->orderBy('admission_no')->get();
            if ($learners->isEmpty()) {
                throw ValidationException::withMessages(['run' => __('ui.reports.errors.no_learners')]);
            }

            $run = ReportRun::query()->updateOrCreate(
                ['class_group_id' => $class->id, 'term_id' => $term->id],
                ['exam_id' => $exam?->id, 'created_by_user_id' => Auth::id(), 'generated_at' => now()],
            );
            $existing = Report::query()->where('report_run_id', $run->id)->lockForUpdate()->get()->keyBy('learner_id');

            $made = 0;
            foreach ($this->snapshots->for($class, $term, $exam, $learners) as $learnerId => $snapshot) {
                $report = $existing->get($learnerId) ?? new Report(['report_run_id' => $run->id, 'learner_id' => $learnerId]);
                if ($report->status === ReportStatus::Published) {
                    continue;
                }
                $this->files->forget($report);
                $report->fill([
                    'snapshot' => $snapshot,
                    'status' => $snapshot['comment'] === null ? ReportStatus::Draft : ReportStatus::Remarked,
                    'signed_by_user_id' => null, 'signed_at' => null, 'signature_path' => null, 'stamp_path' => null,
                ])->save();
                $made++;
            }

            // Someone who has left the class since keeps only a report already released.
            foreach ($existing as $learnerId => $report) {
                if ($report->status !== ReportStatus::Published && ! $learners->contains('id', $learnerId)) {
                    $this->files->forget($report);
                    $report->delete();
                }
            }

            $this->audit->handle('reports.generated', $run, null, ['reports' => $made]);

            return $run;
        });
    }

    /** @throws ValidationException */
    private function check(ClassGroup $class, Term $term, ?Exam $exam): void
    {
        $fail = fn (string $code, array $with = []) => throw ValidationException::withMessages(['run' => __('ui.reports.errors.'.$code, $with)]);

        if ($term->academic_year_id !== $class->academic_year_id) {
            $fail('term_year');
        }

        $legacy = $class->level->band === 'legacy';
        if ($legacy && ($exam === null || $exam->level_id !== $class->level_id || $exam->term_id !== $term->id)) {
            $fail('exam_needed');
        }
        if (! $legacy && $exam !== null) {
            $fail('exam_not_cbc');
        }
        if (! $legacy && ReportWeights::parse((string) $this->settings->get(SettingCatalogue::REPORT_CBC_WEIGHTS)) === []) {
            $fail('no_weights');
        }

        // A mark sheet still being typed would be silently missing from the report.
        $sheets = Assessment::query()->where('status', AssessmentStatus::Draft)
            ->whereHas('allocation', fn ($q) => $q->where('class_group_id', $class->id));
        $exam === null
            ? $sheets->where('term_id', $term->id)->whereNull('exam_id')
            : $sheets->whereIn('exam_id', $exam->kind === ExamKind::Combined ? array_column($exam->components ?? [], 'exam_id') : [$exam->id]);
        $drafts = $sheets->count();
        if ($drafts > 0) {
            $fail('drafts', ['count' => $drafts]);
        }
    }
}
