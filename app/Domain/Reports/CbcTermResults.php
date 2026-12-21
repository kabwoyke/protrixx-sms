<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\School\Models\Term;
use LogicException;

/**
 * A class's CBC subject results for one term, from submitted and locked assessments and the
 * school's weights. A kind of assessment no one ran for a subject is left out and the rest
 * rescaled; a learner with no mark in one that did run is incomplete (STUB rules, see
 * OPEN-QUESTIONS). The weighing itself is the grading engine's.
 *
 * @phpstan-type Component array{type: string, weight: int, percent: string|null}
 * @phpstan-type SubjectResult array{subject_id: string, subject: string, status: 'graded'|'incomplete'|'exempt'|'level', percent: string|null, band: string|null, points: string|null, scheme_id: string, components: list<Component>}
 */
final class CbcTermResults
{
    public function __construct(private readonly GradingEvaluator $evaluator) {}

    /**
     * @param  array<string, int>  $weights  type => percent, totalling 100
     * @return array<string, list<SubjectResult>> learner id => subjects in name order
     */
    public function for(ClassGroup $class, Term $term, array $weights): array
    {
        $assessments = Assessment::query()->with(['allocation', 'scheme'])->where('term_id', $term->id)->whereNull('exam_id')
            ->whereIn('status', [AssessmentStatus::Submitted, AssessmentStatus::Locked])
            ->whereHas('allocation', fn ($q) => $q->where('class_group_id', $class->id))
            ->orderBy('created_at')->orderBy('id')->get();

        $results = [];
        foreach (AssessmentResult::query()->whereIn('assessment_id', $assessments->modelKeys())->get() as $result) {
            $results[$result->assessment_id][$result->learner_id] = $result;
        }

        $bySubject = $assessments->groupBy(fn (Assessment $a): string => $a->allocation->subject_id);
        $subjects = Subject::query()->whereIn('id', $bySubject->keys())->orderBy('name')->get();

        $report = [];
        foreach ($subjects as $subject) {
            $sheets = $bySubject->get($subject->id) ?? collect();
            $learners = [];
            foreach ($sheets as $sheet) {
                foreach ($results[$sheet->id] ?? [] as $learnerId => $result) {
                    // Nothing but blank cells: the learner does not take the subject.
                    if ($result->score !== null || $result->level !== null || $result->is_absent || $result->is_exempt) {
                        $learners[$learnerId] = true;
                    }
                }
            }

            foreach (array_keys($learners) as $learnerId) {
                $report[$learnerId][] = $this->subject($subject, $sheets->all(), $results, (string) $learnerId, $weights);
            }
        }

        return $report;
    }

    /**
     * @param  array<int, Assessment>  $sheets  oldest first
     * @param  array<string, array<string, AssessmentResult>>  $results
     * @param  array<string, int>  $weights
     * @return SubjectResult
     */
    private function subject(Subject $subject, array $sheets, array $results, string $learnerId, array $weights): array
    {
        $parts = [];
        $components = [];
        $scheme = null;
        $level = null;
        $latestSchemeId = '';
        foreach ($sheets as $sheet) {
            $latestSchemeId = $sheet->grading_scheme_id;
            $result = $results[$sheet->id][$learnerId] ?? null;
            if ($result?->level !== null) {
                $level = [$result, $sheet];
            }
        }

        foreach ($weights as $type => $weight) {
            $ran = array_filter($sheets, fn (Assessment $a): bool => $a->type->value === $type && $a->out_of !== null);
            $percents = [];
            $missing = false;
            foreach ($ran as $sheet) {
                $scheme = $scheme === null || $sheet->created_at >= $scheme->created_at ? $sheet : $scheme;
                $result = $results[$sheet->id][$learnerId] ?? null;
                if ($result !== null && $result->is_exempt) {
                    continue;
                }
                if ($result === null || $result->percent === null) {
                    $missing = true;

                    continue;
                }
                $percents[] = (string) $result->percent;
            }

            $percent = $missing || $percents === [] ? null : $this->mean($percents);
            // Nothing ran, or the learner was excused from all of it: the other kinds carry the weight.
            $excused = $ran === [] || (! $missing && $percents === []);
            $parts[] = ['score' => $percent, 'outOf' => 100, 'weight' => (string) $weight, 'exempt' => $excused];
            if ($ran !== []) {
                $components[] = ['type' => $type, 'weight' => $weight, 'percent' => $percent];
            }
        }

        if ($scheme === null) {
            // Only levels were recorded: the latest one stands.
            return $level === null
                ? $this->row($subject, $components, 'incomplete', null, null, null, $latestSchemeId)
                : $this->row($subject, $components, 'level', null, $level[0]->level, $level[0]->points, $level[1]->grading_scheme_id);
        }

        $graded = $this->evaluator->papers($scheme->scheme->definition, 'weighted', $parts);

        return match ($graded['status']) {
            'graded' => $this->row($subject, $components, 'graded', (string) $graded['rounded'], (string) $graded['band'], (string) $graded['points'], $scheme->grading_scheme_id),
            'exempt' => $this->row($subject, $components, 'exempt', null, null, null, $scheme->grading_scheme_id),
            'incomplete' => $this->row($subject, $components, 'incomplete', null, null, null, $scheme->grading_scheme_id),
            // Never passed off as a gap in the marks.
            default => throw new LogicException('The grading engine refused a term result: '.$graded['code']),
        };
    }

    /**
     * @param  list<Component>  $components
     * @param  'graded'|'incomplete'|'exempt'|'level'  $status
     * @return SubjectResult
     */
    private function row(Subject $subject, array $components, string $status, ?string $percent, ?string $band, ?string $points, string $schemeId): array
    {
        return [
            'subject_id' => $subject->id, 'subject' => $subject->name, 'status' => $status, 'percent' => $percent,
            'band' => $band, 'points' => $points, 'scheme_id' => $schemeId, 'components' => $components,
        ];
    }

    /** @param  non-empty-array<int, string>  $percents */
    private function mean(array $percents): string
    {
        $sum = array_sum(array_map(fn (string $p): int => (int) ScaledDecimal::parse($p), $percents));
        $text = ScaledDecimal::format(ScaledDecimal::roundRatio($sum, count($percents), 'half_up', ScaledDecimal::DIGITS), ScaledDecimal::DIGITS);

        return rtrim(rtrim($text, '0'), '.');
    }
}
