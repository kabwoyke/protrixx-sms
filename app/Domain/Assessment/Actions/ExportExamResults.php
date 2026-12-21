<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\ResultsVisibility;
use App\Domain\Audit\Actions\RecordAudit;
use Illuminate\Support\Facades\Gate;

/** An exam's results as rows, narrowed to what the person may see. Every export is recorded. */
final class ExportExamResults
{
    public function __construct(
        private readonly ExamResults $results,
        private readonly ResultsVisibility $visibility,
        private readonly RecordAudit $audit,
    ) {}

    /** @return list<list<string>> the header row first */
    public function handle(Exam $exam, ?string $classId = null, ?Exam $previous = null): array
    {
        abort_unless(Gate::any([PermissionCatalogue::ASSESSMENTS_ENTER, PermissionCatalogue::ASSESSMENTS_MANAGE]), 403);

        $results = $this->visibility->narrow($this->results->for($exam, $previous));

        $header = ['admission_no', 'name', 'class'];
        foreach ($results['subjects'] as $name) {
            array_push($header, $name.' %', $name.' grade');
        }
        array_push($header, 'total_points', 'total_marks', 'mean_points', 'mean_grade', 'class_position', 'form_position', 'mean_change');

        $rows = [$header];
        foreach ($results['rows'] as $row) {
            if ($classId !== null && $row['class_id'] !== $classId) {
                continue;
            }

            $line = [$row['admission_no'], $row['name'], $row['class']];
            foreach (array_keys($results['subjects']) as $subjectId) {
                $score = $row['subjects'][$subjectId] ?? null;
                $code = $score === null ? '' : ($score['status'] === 'exempt' ? 'EX' : ($score['absent'] ? 'AB' : ($score['status'] === 'incomplete' ? 'INC' : '')));
                array_push($line, $score['marks'] ?? $code, (string) ($score['band'] ?? ''));
            }
            $overall = $row['overall'];
            $rows[] = [...$line, (string) ($overall['points'] ?? ''), (string) ($overall['marks'] ?? ''), (string) ($overall['mean'] ?? ''), (string) ($overall['grade'] ?? ''),
                (string) $row['class_position'], (string) $row['form_position'], (string) ($row['deviation']['mean'] ?? '')];
        }

        $this->audit->handle('exams.results_exported', null, null, ['exam' => $exam->id, 'learners' => count($rows) - 1]);

        return $rows;
    }
}
