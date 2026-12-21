<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Models\ArchiveBatch;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\SchemeTemplates;
use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Gives demo-secondary two Form 4 classes, made-up learners and subjects, a published scheme (the
 * KCSE template with its placeholder boundaries), two submitted exams and a little history.
 * Running it again adds nothing.
 */
class DemoExamsSeeder extends Seeder
{
    private const SCHOOL = 'demo-secondary';

    private const PER_CLASS = 8;

    /** name => [mean grade role, paper totals] */
    private const SUBJECTS = [
        'Demo Mathematics' => ['mathematics', [100, 100]],
        'Demo English' => ['english', [60, 80, 60]],
        'Demo Kiswahili' => ['kiswahili', [80, 80, 40]],
        'Demo Biology' => ['science', [80, 80, 40]],
        'Demo Chemistry' => ['science', [80, 80, 40]],
        'Demo Physics' => ['science', [80, 80, 40]],
        'Demo History' => ['humanity', [100, 100]],
        'Demo Business' => ['technical', [100]],
    ];

    public function run(SchemeTemplates $templates, GradingEvaluator $grading): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo data is for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        Tenancy::run(DemoSchoolsSeeder::tenantId(self::SCHOOL), function () use ($templates, $grading): void {
            if (Exam::query()->exists()) {
                return;
            }

            DB::transaction(fn () => $this->school($templates->all()['kcse-12-point'], $grading));
        });
    }

    /** @param  array<string, mixed>  $template */
    private function school(array $template, GradingEvaluator $grading): void
    {
        app(SyncLevels::class)->handle([SyncLevels::LEGACY]);
        $year = $this->year();
        $term = Term::query()->where('academic_year_id', $year->id)->orderBy('number')->firstOrFail();
        $form = Level::query()->where('code', 'form_4')->sole();
        $scheme = $this->scheme($template);

        $teacher = fn (string $role): string => SchoolMembership::query()->whereHas('user', fn ($q) => $q->where('email', DemoSchoolsSeeder::email(self::SCHOOL, $role)))->sole()->id;

        $classes = [];
        foreach (['East', 'West'] as $i => $name) {
            $classes[] = ClassGroup::query()->create([
                'academic_year_id' => $year->id, 'level_id' => $form->id, 'stream_id' => Stream::query()->firstOrCreate(['name' => $name])->id,
                'class_teacher_membership_id' => $i === 0 ? $teacher('class_teacher') : null,
            ]);
        }

        $learners = [];
        $number = 0;
        foreach ($classes as $class) {
            foreach (range(1, self::PER_CLASS) as $ignored) {
                $number++;
                $learner = Learner::factory()->create(['admission_no' => sprintf('DEMO-F4-%03d', $number), 'admitted_on' => $term->starts_on]);
                Enrolment::factory()->create(['learner_id' => $learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $year->id, 'started_on' => $term->starts_on]);
                $learners[$class->id][] = $learner->id;
            }
        }

        $subjects = [];
        foreach (self::SUBJECTS as $name => [$role, $totals]) {
            $subject = Subject::query()->create(['curriculum' => '844', 'band' => 'legacy', 'name' => $name]);
            $subject->forceFill(['exam_role' => $role])->save();
            foreach ($classes as $class) {
                SubjectAllocation::query()->create([
                    'class_group_id' => $class->id, 'subject_id' => $subject->id, 'lessons_per_week' => 4,
                    'teacher_membership_id' => $name === 'Demo Mathematics' ? $teacher('subject_teacher') : null,
                ]);
            }
            $subjects[] = [$subject, $totals];
        }

        foreach ([['Demo mid-term', ExamKind::MidTerm], ['Demo end term', ExamKind::EndTerm]] as $e => [$name, $kind]) {
            $exam = Exam::query()->create(['term_id' => $term->id, 'level_id' => $form->id, 'kind' => $kind, 'name' => $name, 'grading_scheme_id' => $scheme->id]);

            foreach ($subjects as $s => [$subject, $totals]) {
                $papers = array_map(fn (int $i, int $total): array => ['number' => $i + 1, 'name' => 'Paper '.($i + 1), 'out_of' => $total, 'weight' => null], array_keys($totals), $totals);
                ExamSubject::query()->create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'grading_scheme_id' => $scheme->id, 'method' => 'sum', 'papers' => $papers]);

                foreach ($classes as $c => $class) {
                    $allocation = SubjectAllocation::query()->where('class_group_id', $class->id)->where('subject_id', $subject->id)->sole();
                    foreach ($papers as $paper) {
                        $sheet = Assessment::query()->create([
                            'term_id' => $term->id, 'allocation_id' => $allocation->id, 'grading_scheme_id' => $scheme->id, 'exam_id' => $exam->id,
                            'paper_number' => $paper['number'], 'type' => AssessmentType::from($kind->value),
                            'title' => count($papers) === 1 ? $name : $name.' · '.$paper['name'], 'out_of' => $paper['out_of'],
                        ]);
                        $sheet->forceFill(['status' => 'submitted'])->save();
                        $this->marks($sheet, $learners[$class->id], $scheme, $grading, $e * 5 + $s * 11 + $c * 17 + $paper['number'] * 3);
                    }
                }
            }
        }

        $batch = ArchiveBatch::query()->create(['original_name' => 'demo-archive.csv', 'total_rows' => 3]);
        foreach ([['Demo English', '72', 'B'], ['Demo Mathematics', '81', 'A-'], ['TOTAL', '371', null]] as [$subject, $score, $grade]) {
            ArchiveResult::query()->create([
                'archive_batch_id' => $batch->id, 'learner_id' => $learners[$classes[0]->id][0], 'exam_type' => 'kcpe', 'year' => $year->year - 4,
                'subject' => $subject, 'score' => $score, 'out_of' => $subject === 'TOTAL' ? 500 : 100, 'grade' => $grade,
            ]);
        }
    }

    /** @param list<string> $learnerIds */
    private function marks(Assessment $sheet, array $learnerIds, GradingScheme $scheme, GradingEvaluator $grading, int $seed): void
    {
        foreach ($learnerIds as $i => $learnerId) {
            $score = (string) intdiv($sheet->out_of * (30 + (($i * 13 + $seed * 7) % 65)), 100);
            $graded = $grading->outOf($scheme->definition, $score, $sheet->out_of);
            if ($graded['status'] !== 'graded') {
                throw new RuntimeException('The demo scheme could not grade a demo mark.');
            }
            AssessmentResult::query()->create([
                'assessment_id' => $sheet->id, 'learner_id' => $learnerId, 'score' => $score,
                'percent' => $graded['rounded'], 'level' => $graded['band'], 'points' => $graded['points'], 'revision' => 1,
            ]);
        }
    }

    /** demo-secondary has not finished setting up, so it may have no calendar yet (illustrative dates). */
    private function year(): AcademicYear
    {
        $number = (int) now()->year;
        $year = AcademicYear::query()->firstOrCreate(['year' => $number], ['starts_on' => "{$number}-01-05", 'ends_on' => "{$number}-11-27"]);
        $year->terms()->firstOrCreate(['number' => 1], ['starts_on' => "{$number}-01-05", 'ends_on' => "{$number}-04-03"]);

        return $year;
    }

    /** @param  array<string, mixed>  $template */
    private function scheme(array $template): GradingScheme
    {
        $family = (string) Str::ulid();
        $name = 'Demo KCSE scheme (unverified)';
        $scheme = GradingScheme::query()->create([
            'family_id' => $family, 'version' => 1, 'name' => $name, 'template_id' => 'kcse-12-point',
            'definition' => array_merge($template, ['id' => strtolower($family), 'name' => $name, 'status' => 'draft', 'source' => 'Demo data']),
        ]);
        $scheme->forceFill(['published_at' => now()])->save();

        return $scheme;
    }
}
