<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Models\NationalResult;

/**
 * A learner's school marks year by year, and an estimate under a scheme's weighting. It reads
 * submitted and locked assessments only. It is worked out each time and stored nowhere: it is not
 * a report and never an official result. Screens authorise the caller.
 *
 * @phpstan-type Year array{year: int, level: string, level_name: string, subject: string, percent: string, marks: int}
 */
final class LearnerProgress
{
    public function __construct(private readonly GradingEvaluator $grading) {}

    /**
     * The mean mark per subject per year. Level-only and absent entries have no mark and are left
     * out, never counted as zero.
     *
     * @return list<Year>
     */
    public function history(string $learnerId): array
    {
        $results = AssessmentResult::query()->where('learner_id', $learnerId)->where('is_absent', false)->whereNotNull('percent')->get(['assessment_id', 'percent']);
        $assessments = Assessment::query()->with(['allocation.subject', 'allocation.classGroup.level', 'allocation.classGroup.academicYear'])
            ->whereIn('id', $results->pluck('assessment_id'))->whereIn('status', [AssessmentStatus::Submitted, AssessmentStatus::Locked])->get()->keyBy('id');

        $groups = [];
        foreach ($results as $result) {
            $assessment = $assessments->get($result->assessment_id);
            if ($assessment === null) {
                continue;
            }
            $class = $assessment->allocation->classGroup;
            $key = $class->academicYear->year.'|'.$class->level->code.'|'.$assessment->allocation->subject->name;
            $groups[$key] ??= ['year' => $class->academicYear->year, 'level' => $class->level->code, 'level_name' => $class->level->name, 'subject' => $assessment->allocation->subject->name, 'scores' => []];
            $groups[$key]['scores'][] = (string) $result->percent;
        }
        ksort($groups);

        return array_values(array_map(fn (array $g): array => [
            'year' => $g['year'], 'level' => $g['level'], 'level_name' => $g['level_name'], 'subject' => $g['subject'],
            'percent' => $this->mean($g['scores']), 'marks' => count($g['scores']),
        ], $groups));
    }

    /**
     * Each KJSEA subject under the scheme's weighting. A part with no marks leaves the subject
     * incomplete; nothing is filled in.
     *
     * @return list<array{subject: string, kjsea: string|null, sba: string|null, kpsea: string|null, band: string|null, score: string|null, missing: list<string>}>|null
     *                                                                                                                                                                   null when the scheme does not say what to weigh
     */
    public function estimate(string $learnerId, GradingScheme $scheme): ?array
    {
        $definition = $scheme->definition;
        $levels = $definition['inputs']['sba_levels'] ?? null;
        if ($levels === null || ($definition['weighting'] ?? null) === null) {
            return null;
        }

        // The latest sitting of each exam counts.
        $national = NationalResult::query()->where('learner_id', $learnerId)->whereNotNull('score')->get()
            ->groupBy(fn (NationalResult $r): string => $r->exam->value)
            ->map(fn ($rows) => $rows->where('year', $rows->max('year')));
        $kpseaScores = array_values($national->get(NationalExam::Kpsea->value)?->pluck('score')->all() ?? []);
        $kpsea = $kpseaScores === [] ? null : $this->mean($kpseaScores);

        $subjects = [];
        $kjsea = [];
        foreach ($national->get(NationalExam::Kjsea->value) ?? [] as $record) {
            $subjects[mb_strtolower($record->subject)] = $record->subject;
            $kjsea[mb_strtolower($record->subject)] = $record->score;
        }

        // A repeated grade is averaged, then each grade counts once.
        $school = [];
        foreach ($this->history($learnerId) as $row) {
            if (in_array($row['level'], $levels, true)) {
                $subjects[mb_strtolower($row['subject'])] ??= $row['subject'];
                $school[mb_strtolower($row['subject'])][$row['level']][] = $row['percent'];
            }
        }
        ksort($subjects);

        $rows = [];
        foreach ($subjects as $key => $name) {
            $years = $school[$key] ?? [];
            $sba = $years !== [] && count($years) === count($levels) ? $this->mean(array_map($this->mean(...), array_values($years))) : null;
            $parts = ['kjsea' => $kjsea[$key] ?? null, 'sba' => $sba, 'kpsea' => $kpsea];
            $names = array_column($definition['weighting'], 'component');
            $graded = $this->grading->weighted($definition, array_intersect_key($parts, array_flip($names)));

            $rows[] = ['subject' => $name] + $parts + [
                'band' => $graded['status'] === 'graded' ? $graded['band'] : null,
                'score' => $graded['status'] === 'graded' ? $graded['rounded'] : null,
                'missing' => $graded['status'] === 'incomplete' ? $graded['missing'] : [],
            ];
        }

        return $rows;
    }

    /** @param  non-empty-array<int, string>  $scores */
    private function mean(array $scores): string
    {
        $sum = array_sum(array_map(fn (string $score): int => (int) ScaledDecimal::parse($score), $scores));
        $text = ScaledDecimal::format(ScaledDecimal::roundRatio($sum, count($scores), 'half_up', ScaledDecimal::DIGITS), ScaledDecimal::DIGITS);

        return rtrim(rtrim($text, '0'), '.');
    }
}
