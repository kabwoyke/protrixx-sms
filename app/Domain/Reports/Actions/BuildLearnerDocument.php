<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Assessment\LearnerProgress;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\LogoDataUri;
use Illuminate\Support\Facades\Gate;

/**
 * A transcript, a transfer letter or a leaving letter, made when asked for and never kept. A
 * letter is only for a learner who has left. Provisional wording: no official layout was supplied.
 */
final class BuildLearnerDocument
{
    public const TRANSCRIPT = 'transcript';

    public const KINDS = [self::TRANSCRIPT, 'transfer', 'leaving'];

    public function __construct(
        private readonly VisibleLearners $visible,
        private readonly LearnerProgress $progress,
        private readonly LearnerResults $results,
        private readonly LogoDataUri $logo,
        private readonly RecordAudit $audit,
    ) {}

    /** @return array{view: string, data: array<string, mixed>} */
    public function handle(Learner $learner, string $kind): array
    {
        Gate::authorize(PermissionCatalogue::REPORTS_MANAGE);
        abort_unless(in_array($kind, self::KINDS, true), 404);
        $learner = $this->visible->query()->whereKey($learner->id)->whereNull('processing_restricted_at')->firstOrFail();
        abort_if($kind !== self::TRANSCRIPT && $learner->status === 'active', 404);

        $school = Tenant::current();
        $data = ['school' => $school, 'logo' => $this->logo->for($school), 'learner' => $learner, 'kind' => $kind, 'issuedOn' => now('Africa/Nairobi')->format('d M Y')];

        if ($kind === self::TRANSCRIPT) {
            $data += [
                'years' => collect($this->progress->history($learner->id))->groupBy(fn (array $r): string => $r['year'].' · '.$r['level_name'])->all(),
                'national' => NationalResult::query()->where('learner_id', $learner->id)->orderBy('year')->orderBy('exam')->orderBy('subject')->get(),
                'archive' => $this->results->archived($learner->id),
            ];
        } else {
            $enrolment = Enrolment::query()->with(['classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])->where('learner_id', $learner->id)->orderByDesc('started_on')->orderByDesc('id')->first();
            $left = LearnerStatusHistory::query()->where('learner_id', $learner->id)->orderByDesc('effective_on')->orderByDesc('created_at')->first();
            $data += [
                'lastClass' => $enrolment === null ? null : $enrolment->classGroup->displayName().' ('.$enrolment->classGroup->academicYear->year.')',
                'leftOn' => ($enrolment->ended_on ?? $left?->effective_on)?->format('d M Y'),
            ];
        }

        $this->audit->handle('learner.document_generated', $learner, null, ['kind' => $kind]);

        return ['view' => $kind === self::TRANSCRIPT ? 'pdf.report.transcript' : 'pdf.report.leaving', 'data' => $data];
    }
}
