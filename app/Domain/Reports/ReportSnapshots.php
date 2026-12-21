<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Grading\Ranker;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Assessment\RatingFramework;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\Term;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Support\Collection;

/**
 * Builds what each report card prints, as plain data: names, results, ratings, remarks and the
 * scheme versions used. Nothing is looked up again when it is printed.
 */
final class ReportSnapshots
{
    public const CBC = 'cbc-1';

    public const LEGACY = '844-1';

    public function __construct(
        private readonly CbcTermResults $cbc,
        private readonly ExamResults $exams,
        private readonly RatingFramework $framework,
        private readonly Ranker $ranker,
        private readonly TenantSettings $settings,
    ) {}

    /**
     * @param  Collection<int, Learner>  $learners
     * @return array<string, array<string, mixed>> learner id => snapshot
     */
    public function for(ClassGroup $class, Term $term, ?Exam $exam, Collection $learners): array
    {
        $class->loadMissing(['level', 'stream']);
        $term->loadMissing('academicYear');

        $results = $exam === null ? $this->cbcResults($class, $term) : $this->examResults($exam, $class);
        $comments = LearnerComment::query()->where('term_id', $term->id)->whereIn('learner_id', $learners->pluck('id'))->pluck('body', 'learner_id');
        $ratings = $exam === null ? $this->ratings($term, $learners) : [];
        $schemes = $this->schemes(array_merge($exam === null ? [] : [$exam->grading_scheme_id], ...array_values(array_map(fn (array $r): array => array_column($r['subjects'], 'scheme_id'), $results))));

        $snapshots = [];
        foreach ($learners as $learner) {
            $mine = $results[$learner->id] ?? ['subjects' => [], 'overall' => null, 'class_position' => null, 'form_position' => null];
            $used = array_values(array_unique(array_merge($exam === null ? [] : [$exam->grading_scheme_id], array_column($mine['subjects'], 'scheme_id'))));

            $snapshots[$learner->id] = [
                'template' => $exam === null ? self::CBC : self::LEGACY,
                'band' => $class->level->band,
                'level' => $class->level->name,
                'class' => $class->displayName(),
                'year' => $term->academicYear->year,
                'term' => $term->number,
                'term_ends' => $term->ends_on->toDateString(),
                'exam' => $exam?->name,
                'learner' => ['name' => $learner->fullName(), 'admission_no' => $learner->admission_no, 'upi' => $learner->upi, 'assessment_no' => $learner->knec_assessment_no],
                'subjects' => $mine['subjects'],
                'overall' => $mine['overall'],
                'class_position' => $mine['class_position'],
                'form_position' => $mine['form_position'],
                'ratings' => $ratings[$learner->id] ?? [],
                'ratings_stub' => $exam === null && $this->framework->isStub(),
                'comment' => $comments[$learner->id] ?? null,
                'schemes' => array_values(array_map(fn (string $id): array => $schemes[$id], array_filter($used, fn (string $id): bool => isset($schemes[$id])))),
            ];
        }

        return $snapshots;
    }

    /** @return array<string, array{subjects: list<array<string, mixed>>, overall: null, class_position: int|null, form_position: null}> */
    private function cbcResults(ClassGroup $class, Term $term): array
    {
        $weights = ReportWeights::parse((string) $this->settings->get(SettingCatalogue::REPORT_CBC_WEIGHTS));
        $all = $this->cbc->for($class, $term, $weights);

        $positions = [];
        if ($this->settings->bool(SettingCatalogue::RANKING_CBC)) {
            // Only learners with every subject graded are placed.
            $entries = [];
            foreach ($all as $learnerId => $subjects) {
                $graded = array_filter($subjects, fn (array $s): bool => $s['status'] === 'graded');
                if ($graded !== [] && count($graded) === count($subjects)) {
                    $entries[] = ['key' => (string) $learnerId, 'points' => $this->total($graded, 'points'), 'marks' => $this->total($graded, 'percent')];
                }
            }
            $positions = $this->ranker->positions($entries);
        }

        $results = [];
        foreach ($all as $learnerId => $subjects) {
            $results[$learnerId] = ['subjects' => $subjects, 'overall' => null, 'class_position' => $positions[$learnerId] ?? null, 'form_position' => null];
        }

        return $results;
    }

    /** @param  array<array<string, mixed>>  $subjects */
    private function total(array $subjects, string $key): string
    {
        return ScaledDecimal::format(array_sum(array_map(fn (array $s): int => (int) ScaledDecimal::parse((string) $s[$key]), $subjects)), ScaledDecimal::DIGITS);
    }

    /** @return array<string, array{subjects: list<array<string, mixed>>, overall: array<string, mixed>|null, class_position: int|null, form_position: int|null}> */
    private function examResults(Exam $exam, ClassGroup $class): array
    {
        $all = $this->exams->for($exam);

        $results = [];
        foreach ($all['rows'] as $row) {
            if ($row['class_id'] !== $class->id) {
                continue;
            }
            $subjects = [];
            foreach ($all['subjects'] as $subjectId => $name) {
                $score = $row['subjects'][$subjectId] ?? null;
                if ($score !== null) {
                    $subjects[] = ['subject_id' => $subjectId, 'subject' => $name, 'status' => $score['status'], 'absent' => $score['absent'],
                        'percent' => $score['marks'], 'band' => $score['band'], 'points' => $score['points'], 'position' => $score['class_position']];
                }
            }
            $results[$row['learner_id']] = ['subjects' => $subjects, 'overall' => $row['overall'], 'class_position' => $row['class_position'], 'form_position' => $row['form_position']];
        }

        return $results;
    }

    /**
     * Ratings in the words used when they were printed.
     *
     * @param  Collection<int, Learner>  $learners
     * @return array<string, list<array{area: string, item: string, rating: string}>>
     */
    private function ratings(Term $term, Collection $learners): array
    {
        $names = array_merge([], ...array_values($this->framework->areas()));
        $ratings = [];
        foreach (LearnerRating::query()->where('term_id', $term->id)->whereIn('learner_id', $learners->pluck('id'))->orderBy('area')->orderBy('item_code')->get() as $rating) {
            $ratings[$rating->learner_id][] = ['area' => $rating->area, 'item' => $names[$rating->item_code] ?? $rating->item_code, 'rating' => $rating->rating];
        }

        return $ratings;
    }

    /**
     * @param  array<int, string>  $ids
     * @return array<string, array{id: string, name: string, version: int, bands: list<array{code: string, label: string}>}>
     */
    private function schemes(array $ids): array
    {
        $schemes = [];
        foreach (GradingScheme::query()->whereIn('id', array_unique($ids))->get() as $scheme) {
            $schemes[$scheme->id] = ['id' => $scheme->id, 'name' => $scheme->name, 'version' => $scheme->version,
                'bands' => array_values(array_map(fn (array $b): array => ['code' => (string) $b['code'], 'label' => (string) ($b['label'] ?? $b['code'])], $scheme->definition['bands']))];
        }

        return $schemes;
    }
}
