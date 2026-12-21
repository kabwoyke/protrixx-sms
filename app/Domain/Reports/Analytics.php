<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\Term;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * How one grade or form did in a term, built from the very results the report cards print: CBC
 * term results, or the latest 8-4-4 exam of the term. Worked out each time, never stored.
 *
 * Managers of assessments and people who see every learner see everything; others only the
 * classes they are class teacher of and the subjects they teach. Restricted learners are left out.
 *
 * @phpstan-type Fact array{learner_id: string, class_id: string, subject_id: string, subject: string, percent: string|null, band: string|null, scheme_id: string|null}
 * @phpstan-type Group array{key: string, label: string, mean: string, count: int}
 * @phpstan-type View array{subjects: list<Group>, classes: list<Group>, genders: list<Group>, teachers: list<Group>, levels: array<string, array<string, int>>, trend: list<Group>, at_risk: list<array{admission_no: string, name: string, class: string, mean: string}>, threshold: int, source: string|null}
 */
final class Analytics
{
    public function __construct(
        private readonly CbcTermResults $cbc,
        private readonly ExamResults $exams,
        private readonly TenantSettings $settings,
    ) {}

    /** @return View */
    public function for(Level $level, Term $term): array
    {
        $term = Term::query()->whereKey($term->id)->firstOrFail();
        $classes = ClassGroup::query()->with(['level', 'stream'])->where('level_id', $level->id)->where('academic_year_id', $term->academic_year_id)->get()->keyBy('id');
        $everything = Gate::any([P::ASSESSMENTS_MANAGE, P::LEARNERS_VIEW_ALL]);
        $allocations = SubjectAllocation::query()->whereIn('class_group_id', $classes->keys())->get();
        $visible = $everything ? null : $this->visible($classes->all(), $allocations->all());

        [$facts, $source] = $this->facts($level, $term, $classes->all(), $visible);
        $learners = Learner::query()->whereIn('id', array_column($facts, 'learner_id'))->whereNull('processing_restricted_at')
            ->get(['id', 'tenant_id', 'admission_no', 'first_name', 'middle_name', 'last_name', 'gender'])->keyBy('id');
        $facts = array_values(array_filter($facts, fn (array $f): bool => $learners->has($f['learner_id'])));

        $levels = [];
        foreach ($facts as $fact) {
            if ($fact['band'] !== null) {
                $levels[$fact['subject']][$fact['band']] = ($levels[$fact['subject']][$fact['band']] ?? 0) + 1;
            }
        }
        ksort($levels);

        // Best band first, by where each starts in its scheme: by name, AE would come before EE.
        $floor = [];
        foreach (GradingScheme::query()->whereIn('id', array_unique(array_filter(array_column($facts, 'scheme_id'))))->orderBy('id')->get() as $scheme) {
            foreach ($scheme->definition['bands'] as $band) {
                $floor[(string) $band['code']] ??= (float) ($band['min'] ?? 0);
            }
        }
        foreach ($levels as &$counts) {
            uksort($counts, fn (string|int $a, string|int $b): int => [$floor[$b] ?? -1, (string) $a] <=> [$floor[$a] ?? -1, (string) $b]);
        }
        unset($counts);

        $teacherOf = [];
        foreach ($allocations as $allocation) {
            if ($allocation->teacher_membership_id !== null) {
                $teacherOf[$allocation->class_group_id][$allocation->subject_id] = $allocation->teacher_membership_id;
            }
        }
        $names = SchoolMembership::query()->with('user')->whereIn('id', array_merge([], ...array_map(array_values(...), array_values($teacherOf))))->get()
            ->mapWithKeys(fn (SchoolMembership $m): array => [$m->id => (string) $m->user?->name])->all();

        $threshold = (int) $this->settings->get(SettingCatalogue::AT_RISK_PERCENT);
        $atRisk = [];
        foreach ($this->group($facts, fn (array $f): array => [$f['learner_id'], $f['learner_id']]) as $row) {
            if ($threshold > 0 && (int) ScaledDecimal::parse($row['mean']) < $threshold * ScaledDecimal::FACTOR) {
                $learner = $learners->get($row['key']);
                $classId = current(array_filter($facts, fn (array $f): bool => $f['learner_id'] === $row['key']))['class_id'] ?? '';
                $atRisk[] = ['admission_no' => (string) $learner?->admission_no, 'name' => (string) $learner?->fullName(), 'class' => $classes->get($classId)?->displayName() ?? '', 'mean' => $row['mean']];
            }
        }
        usort($atRisk, fn (array $a, array $b): int => [(float) $a['mean'], $a['admission_no']] <=> [(float) $b['mean'], $b['admission_no']]);

        $restricted = Learner::query()->whereNotNull('processing_restricted_at')->pluck('id')->flip();
        $trend = [];
        foreach (Term::query()->where('academic_year_id', $term->academic_year_id)->orderBy('number')->get() as $each) {
            $past = $each->id === $term->id ? $facts : array_values(array_filter(
                $this->facts($level, $each, $classes->all(), $visible)[0],
                fn (array $f): bool => ! $restricted->has($f['learner_id']),
            ));
            foreach ($this->group($past, fn (array $f): array => [(string) $each->number, __('ui.assessments.term_number', ['number' => $each->number])]) as $row) {
                $trend[] = $row;
            }
        }

        return [
            'subjects' => $this->group($facts, fn (array $f): array => [$f['subject_id'], $f['subject']]),
            'classes' => $this->group($facts, fn (array $f): array => [$f['class_id'], $classes->get($f['class_id'])?->displayName() ?? '']),
            'genders' => $this->group($facts, fn (array $f): array => [(string) $learners->get($f['learner_id'])?->gender, __('ui.analytics.gender.'.$learners->get($f['learner_id'])?->gender)]),
            'teachers' => $this->group($facts, function (array $f) use ($teacherOf, $names, $classes): ?array {
                $teacher = $teacherOf[$f['class_id']][$f['subject_id']] ?? null;

                return $teacher === null ? null : [$teacher.$f['class_id'].$f['subject_id'], ($names[$teacher] ?? '').' · '.$f['subject'].' · '.($classes->get($f['class_id'])?->displayName() ?? '')];
            }),
            'levels' => $levels,
            'trend' => $trend,
            'at_risk' => $atRisk,
            'threshold' => $threshold,
            'source' => $source,
        ];
    }

    /**
     * class id => true for every subject, or the subject ids taught.
     *
     * @param  array<string, ClassGroup>  $classes
     * @param  array<int, SubjectAllocation>  $allocations
     * @return array<string, true|array<string, true>>
     */
    private function visible(array $classes, array $allocations): array
    {
        $mine = SchoolMembership::query()->where('user_id', Auth::id())->where('status', 'active')->value('id');
        $visible = [];
        foreach ($allocations as $allocation) {
            if ($mine !== null && $allocation->teacher_membership_id === $mine) {
                $taught = is_array($visible[$allocation->class_group_id] ?? null) ? $visible[$allocation->class_group_id] : [];
                $visible[$allocation->class_group_id] = $taught + [$allocation->subject_id => true];
            }
        }
        foreach ($classes as $id => $class) {
            if ($mine !== null && $class->class_teacher_membership_id === $mine) {
                $visible[$id] = true;
            }
        }

        return $visible;
    }

    /**
     * One line for each learner and subject that has a result.
     *
     * @param  array<string, ClassGroup>  $classes
     * @param  array<string, true|array<string, true>>|null  $visible  null: everything
     * @return array{list<Fact>, string|null} the facts, and the exam they came from
     */
    private function facts(Level $level, Term $term, array $classes, ?array $visible): array
    {
        $facts = [];
        $source = null;

        if ($level->band === 'legacy') {
            $exam = Exam::query()->where('level_id', $level->id)->where('term_id', $term->id)->orderByDesc('created_at')->orderByDesc('id')->first();
            if ($exam !== null) {
                $source = $exam->name;
                $results = $this->exams->for($exam);
                $schemes = ExamSubject::query()->where('exam_id', $exam->id)->pluck('grading_scheme_id', 'subject_id')->all();
                foreach ($results['rows'] as $row) {
                    foreach ($row['subjects'] as $subjectId => $score) {
                        if ($score['status'] === 'graded') {
                            $facts[] = ['learner_id' => $row['learner_id'], 'class_id' => $row['class_id'], 'subject_id' => (string) $subjectId, 'subject' => $results['subjects'][$subjectId], 'percent' => $score['marks'], 'band' => $score['band'], 'scheme_id' => (string) ($schemes[$subjectId] ?? $exam->grading_scheme_id)];
                        }
                    }
                }
            }
        } else {
            $weights = ReportWeights::parse((string) $this->settings->get(SettingCatalogue::REPORT_CBC_WEIGHTS));
            foreach ($weights === [] ? [] : $classes as $class) {
                foreach ($this->cbc->for($class, $term, $weights) as $learnerId => $subjects) {
                    foreach ($subjects as $s) {
                        if ($s['status'] === 'graded' || $s['status'] === 'level') {
                            $facts[] = ['learner_id' => (string) $learnerId, 'class_id' => $class->id, 'subject_id' => $s['subject_id'], 'subject' => $s['subject'], 'percent' => $s['percent'], 'band' => $s['band'], 'scheme_id' => $s['scheme_id']];
                        }
                    }
                }
            }
        }

        if ($visible !== null) {
            $facts = array_values(array_filter($facts, function (array $f) use ($visible): bool {
                $allowed = $visible[$f['class_id']] ?? null;

                return $allowed === true || isset($allowed[$f['subject_id']]);
            }));
        }

        return [$facts, $source];
    }

    /**
     * Mean mark for each group, highest first. Results that are a level with no mark are not
     * averaged.
     *
     * @param  list<Fact>  $facts
     * @param  callable(Fact): (array{string, string}|null)  $by  [key, label], or null to leave out
     * @return list<Group>
     */
    private function group(array $facts, callable $by): array
    {
        $groups = [];
        foreach ($facts as $fact) {
            $at = $fact['percent'] === null ? null : $by($fact);
            if ($at !== null) {
                $groups[$at[0]] ??= ['label' => $at[1], 'sum' => 0, 'count' => 0];
                $groups[$at[0]]['sum'] += (int) ScaledDecimal::parse($fact['percent']);
                $groups[$at[0]]['count']++;
            }
        }

        $rows = [];
        foreach ($groups as $key => $g) {
            // Two decimals, rounded half up.
            $hundredths = ScaledDecimal::roundRatio($g['sum'], $g['count'], 'half_up', 2);
            $rows[] = ['key' => (string) $key, 'label' => $g['label'], 'mean' => ScaledDecimal::format($hundredths, 2), 'count' => $g['count']];
        }
        usort($rows, fn (array $a, array $b): int => [(float) $b['mean'], $a['label']] <=> [(float) $a['mean'], $b['label']]);

        return $rows;
    }
}
