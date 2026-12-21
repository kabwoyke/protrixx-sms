<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Grading\Ranker;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Learners\Models\Learner;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;

/**
 * The results of an exam for the whole form, worked out from submitted and locked mark sheets with
 * the pinned schemes. Nothing is stored: the same marks and versions always give the same answer.
 * It shows everything; ResultsVisibility narrows it for the person looking.
 *
 * @phpstan-type Score array{status: 'graded'|'exempt'|'incomplete', absent: bool, band: string|null, points: string|null, marks: string|null, class_position: int|null, form_position: int|null}
 * @phpstan-type Mean array{status: 'graded'|'incomplete', grade: string|null, mean: string|null, points: string|null, marks: string|null}
 * @phpstan-type Row array{learner_id: string, admission_no: string, name: string, class_id: string, class: string, subjects: array<string, Score>, overall: Mean|null, class_position: int|null, form_position: int|null, deviation: array{mean: string, points: string}|null}
 * @phpstan-type Average array{points: string, marks: string, count: int}
 * @phpstan-type Results array{subjects: array<string, string>, classes: array<string, string>, rows: list<Row>, means: array<string, array{form: Average, classes: array<string, Average>}>, waiting: int, ranked: bool}
 */
final class ExamResults
{
    public function __construct(
        private readonly GradingEvaluator $evaluator,
        private readonly Ranker $ranker,
        private readonly TenantSettings $settings,
    ) {}

    /** @return Results */
    public function for(Exam $exam, ?Exam $previous = null): array
    {
        $exam = Exam::query()->with(['scheme', 'term'])->whereKey($exam->id)->firstOrFail();
        [$scores, $classOf, $waiting] = $this->scores($exam);

        $ranked = $this->settings->bool(SettingCatalogue::RANKING_844);
        $subjects = Subject::query()->whereIn('id', array_keys(array_merge([], ...array_values($scores))))->orderBy('name')->get();
        $classes = ClassGroup::query()->with(['level', 'stream'])->whereIn('id', array_values($classOf))->get()
            ->mapWithKeys(fn (ClassGroup $c): array => [$c->id => $c->displayName()])->sort()->all();
        $learners = Learner::query()->whereIn('id', array_keys($scores))->whereNull('processing_restricted_at')
            ->orderBy('first_name')->orderBy('last_name')->orderBy('admission_no')
            ->get(['id', 'tenant_id', 'admission_no', 'first_name', 'middle_name', 'last_name']);

        $before = $previous === null ? [] : $this->overalls(Exam::query()->with(['scheme', 'term'])->whereKey($previous->id)->firstOrFail());

        $rows = [];
        foreach ($learners as $learner) {
            $mine = $scores[$learner->id];
            $overall = $this->overall($exam, $mine, $subjects->all());
            $rows[] = [
                'learner_id' => $learner->id,
                'admission_no' => $learner->admission_no,
                'name' => $learner->fullName(),
                'class_id' => $classOf[$learner->id],
                'class' => $classes[$classOf[$learner->id]] ?? '',
                'subjects' => $mine,
                'overall' => $overall,
                'class_position' => null,
                'form_position' => null,
                'deviation' => $this->deviation($overall, $before[$learner->id] ?? null),
            ];
        }

        if ($ranked) {
            $rows = $this->rank($rows, $subjects->modelKeys());
        }

        return [
            'subjects' => $subjects->mapWithKeys(fn (Subject $s): array => [$s->id => $s->name])->all(),
            'classes' => $classes,
            'rows' => $rows,
            'means' => $this->means($rows, $subjects->modelKeys()),
            'waiting' => $waiting,
            'ranked' => $ranked,
        ];
    }

    /**
     * Each learner's subject scores, their class, and how many mark sheets are not submitted yet.
     *
     * @return array{array<string, array<string, Score>>, array<string, string>, int}
     */
    private function scores(Exam $exam): array
    {
        return $exam->kind === ExamKind::Combined ? $this->combinedScores($exam) : $this->paperScores($exam);
    }

    /** @return array{array<string, array<string, Score>>, array<string, string>, int} */
    private function paperScores(Exam $exam): array
    {
        $setups = ExamSubject::query()->with('scheme')->where('exam_id', $exam->id)->get()->keyBy('subject_id');
        $sheets = Assessment::query()->with('allocation')->where('exam_id', $exam->id)->get();
        $ready = $sheets->filter(fn (Assessment $a): bool => $a->status !== AssessmentStatus::Draft)->keyBy('id');

        // learner => subject => paper number => result
        $marks = [];
        $classOf = [];
        foreach (AssessmentResult::query()->whereIn('assessment_id', $ready->modelKeys())->get() as $result) {
            /** @var Assessment $sheet */
            $sheet = $ready->get($result->assessment_id);
            $marks[$result->learner_id][$sheet->allocation->subject_id][(int) $sheet->paper_number] = $result;
            $classOf[$result->learner_id] = $sheet->allocation->class_group_id;
        }

        $scores = [];
        foreach ($marks as $learnerId => $subjects) {
            foreach ($subjects as $subjectId => $papers) {
                $setup = $setups->get($subjectId);
                // A learner with nothing but blank cells does not take the subject.
                if ($setup === null || array_filter($papers, fn (AssessmentResult $r): bool => $r->score !== null || $r->is_absent || $r->is_exempt) === []) {
                    continue;
                }

                $parts = [];
                $absent = false;
                foreach ($setup->papers as $paper) {
                    $result = $papers[$paper['number']] ?? null;
                    $absent = $absent || ($result !== null && $result->is_absent);
                    $parts[] = ['score' => $result?->score, 'outOf' => $paper['out_of'], 'weight' => $paper['weight'], 'exempt' => $result !== null && $result->is_exempt];
                }

                $scores[$learnerId][$subjectId] = $this->score($this->evaluator->papers($setup->scheme->definition, $setup->method, $parts), $absent);
            }
        }

        return [$scores, array_intersect_key($classOf, $scores), $sheets->count() - $ready->count()];
    }

    /**
     * A combined exam weights the subject percentages of its exams, and grades them with the
     * boundaries of the latest of those exams that has the subject.
     *
     * @return array{array<string, array<string, Score>>, array<string, string>, int}
     */
    private function combinedScores(Exam $exam): array
    {
        $parts = [];
        $classOf = [];
        $schemes = [];
        $waiting = 0;
        foreach ($exam->components ?? [] as $component) {
            $source = Exam::query()->with(['scheme', 'term'])->whereKey($component['exam_id'])->firstOrFail();
            [$scores, $classes, $pending] = $this->paperScores($source);
            $waiting += $pending;
            $classOf = array_replace($classOf, $classes);
            foreach (ExamSubject::query()->with('scheme')->where('exam_id', $source->id)->get() as $setup) {
                $schemes[$setup->subject_id] = $setup->scheme->definition;
                $parts[$setup->subject_id][$source->id] = $component['percent'];
            }
            foreach ($scores as $learnerId => $subjects) {
                foreach ($subjects as $subjectId => $score) {
                    $sat[$learnerId][$subjectId][$source->id] = $score;
                }
            }
        }

        $combined = [];
        foreach ($sat ?? [] as $learnerId => $subjects) {
            foreach ($subjects as $subjectId => $bySource) {
                $list = [];
                $absent = false;
                foreach ($parts[$subjectId] as $sourceId => $percent) {
                    $score = $bySource[$sourceId] ?? null;
                    $absent = $absent || ($score !== null && $score['absent']);
                    $list[] = ['score' => $score['marks'] ?? null, 'outOf' => 100, 'weight' => $percent, 'exempt' => $score !== null && $score['status'] === 'exempt'];
                }

                $combined[$learnerId][$subjectId] = $this->score($this->evaluator->papers($schemes[$subjectId], 'weighted', $list), $absent);
            }
        }

        return [$combined, $classOf, $waiting];
    }

    /**
     * @param  array<string, mixed>  $result  from the evaluator
     * @return Score
     */
    private function score(array $result, bool $absent): array
    {
        $status = match ($result['status']) {
            'graded' => 'graded',
            'exempt' => 'exempt',
            default => 'incomplete',
        };
        $text = fn (string $key): ?string => $status === 'graded' ? (string) $result[$key] : null;

        return ['status' => $status, 'absent' => $absent, 'band' => $text('band'), 'points' => $text('points'), 'marks' => $text('rounded'), 'class_position' => null, 'form_position' => null];
    }

    /**
     * @param  array<string, Score>  $scores
     * @param  array<Subject>  $subjects
     * @return Mean|null null when the exam's scheme makes no mean grade
     */
    private function overall(Exam $exam, array $scores, array $subjects): ?array
    {
        $taken = [];
        foreach ($subjects as $subject) {
            $score = $scores[$subject->id] ?? null;
            if ($score !== null) {
                $taken[] = ['key' => $subject->id, 'role' => $subject->exam_role, 'points' => $score['points'], 'marks' => $score['marks']];
            }
        }

        $result = $this->evaluator->meanGrade($exam->scheme->definition, $taken);

        return match ($result['status']) {
            'graded' => ['status' => 'graded', 'grade' => $result['band'], 'mean' => $result['mean'], 'points' => $result['points'], 'marks' => $result['marks']],
            'incomplete' => ['status' => 'incomplete', 'grade' => null, 'mean' => null, 'points' => null, 'marks' => null],
            default => null,
        };
    }

    /** @return array<string, Mean|null> learner id => mean grade */
    private function overalls(Exam $exam): array
    {
        [$scores] = $this->scores($exam);
        $subjects = Subject::query()->whereIn('id', array_keys(array_merge([], ...array_values($scores))))->get()->all();

        return array_map(fn (array $mine): ?array => $this->overall($exam, $mine, $subjects), $scores);
    }

    /**
     * @param  Mean|null  $now
     * @param  Mean|null  $before
     * @return array{mean: string, points: string}|null
     */
    private function deviation(?array $now, ?array $before): ?array
    {
        if ($now === null || $before === null || $now['status'] !== 'graded' || $before['status'] !== 'graded') {
            return null;
        }

        $change = function (?string $a, ?string $b, int $decimals): string {
            $difference = (int) ScaledDecimal::parse($a) - (int) ScaledDecimal::parse($b);

            return ($difference > 0 ? '+' : ($difference < 0 ? '-' : '')).ScaledDecimal::format(abs($difference), $decimals);
        };

        return ['mean' => $change($now['mean'], $before['mean'], 4), 'points' => $change($now['points'], $before['points'], 0)];
    }

    /**
     * Positions in the form and in the class, by mean grade and in each subject. Only graded
     * results have a place.
     *
     * @param  list<Row>  $rows
     * @param  array<int, int|string>  $subjectIds
     * @return list<Row>
     */
    private function rank(array $rows, array $subjectIds): array
    {
        $form = array_keys($rows);
        $classes = [];
        foreach ($rows as $i => $row) {
            $classes[$row['class_id']][] = $i;
        }

        $overall = fn (array $indexes): array => $this->placed($indexes, fn (int $i): ?array => $rows[$i]['overall']);
        $inForm = $overall($form);
        $inClass = array_replace([], ...array_values(array_map($overall, $classes)));

        $subjectForm = [];
        $subjectClass = [];
        foreach ($subjectIds as $subjectId) {
            $subject = fn (array $indexes): array => $this->placed($indexes, fn (int $i): ?array => $rows[$i]['subjects'][$subjectId] ?? null);
            $subjectForm[$subjectId] = $subject($form);
            $subjectClass[$subjectId] = array_replace([], ...array_values(array_map($subject, $classes)));
        }

        $ranked = [];
        foreach ($rows as $i => $row) {
            $subjects = [];
            foreach ($row['subjects'] as $subjectId => $score) {
                $subjects[$subjectId] = ['class_position' => $subjectClass[$subjectId][$i] ?? null, 'form_position' => $subjectForm[$subjectId][$i] ?? null] + $score;
            }
            $ranked[] = ['subjects' => $subjects, 'class_position' => $inClass[$i] ?? null, 'form_position' => $inForm[$i] ?? null] + $row;
        }

        return $ranked;
    }

    /**
     * @param  array<int, int>  $indexes
     * @param  callable(int): (array{status: string, points: string|null, marks: string|null}|null)  $of
     * @return array<int, int> row index => position, for the graded ones
     */
    private function placed(array $indexes, callable $of): array
    {
        $entries = [];
        foreach ($indexes as $i) {
            $result = $of($i);
            if ($result !== null && $result['status'] === 'graded') {
                $entries[] = ['key' => "r{$i}", 'points' => (string) $result['points'], 'marks' => (string) $result['marks']];
            }
        }

        $positions = [];
        foreach ($this->ranker->positions($entries) as $key => $position) {
            $positions[(int) substr($key, 1)] = $position;
        }

        return $positions;
    }

    /**
     * Subject mean scores, for the form and each class.
     *
     * @param  list<Row>  $rows
     * @param  array<int, int|string>  $subjectIds
     * @return array<string, array{form: Average, classes: array<string, Average>}>
     */
    private function means(array $rows, array $subjectIds): array
    {
        $average = function (array $scores): array {
            $mean = fn (string $key): string => ScaledDecimal::format(ScaledDecimal::roundRatio(
                array_sum(array_map(fn (array $s): int => (int) ScaledDecimal::parse($s[$key]), $scores)), count($scores), 'half_up', 2,
            ), 2);

            return ['points' => $mean('points'), 'marks' => $mean('marks'), 'count' => count($scores)];
        };

        $means = [];
        foreach ($subjectIds as $subjectId) {
            $form = [];
            $classes = [];
            foreach ($rows as $row) {
                $score = $row['subjects'][$subjectId] ?? null;
                if ($score !== null && $score['status'] === 'graded') {
                    $form[] = $score;
                    $classes[$row['class_id']][] = $score;
                }
            }
            if ($form !== []) {
                $means[(string) $subjectId] = ['form' => $average($form), 'classes' => array_map($average, $classes)];
            }
        }

        return $means;
    }
}
