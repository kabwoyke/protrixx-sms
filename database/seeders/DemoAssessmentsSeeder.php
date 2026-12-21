<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\CommentBankEntry;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Assessment\SchemeTemplates;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Gives demo-primary a published scheme (from the unverified KJSEA template), a few made-up
 * learners, two assessments with marks, comment sentences and one national result slip. Running it
 * again adds nothing.
 */
class DemoAssessmentsSeeder extends Seeder
{
    private const SCHOOL = 'demo-primary';

    private const LEARNERS = 12;

    public function run(SchemeTemplates $templates, GradingEvaluator $grading): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo data is for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        Tenancy::run(DemoSchoolsSeeder::tenantId(self::SCHOOL), function () use ($templates, $grading): void {
            if (GradingScheme::query()->exists()) {
                return;
            }

            DB::transaction(fn () => $this->school($templates, $grading));
        });
    }

    private function school(SchemeTemplates $templates, GradingEvaluator $grading): void
    {
        $scheme = $this->scheme($templates->all()['cbc-8-level-kjsea']);

        // The class the demo class teacher has, which also has subject teachers.
        $class = ClassGroup::query()->whereNotNull('class_teacher_membership_id')->firstOrFail();
        $term = Term::query()->where('academic_year_id', $class->academic_year_id)->orderBy('number')->firstOrFail();
        $allocation = SubjectAllocation::query()->where('class_group_id', $class->id)->whereNotNull('teacher_membership_id')->orderBy('id')->firstOrFail();

        $learners = [];
        foreach (range(1, self::LEARNERS) as $i) {
            $learners[] = $learner = Learner::factory()->create(['admission_no' => sprintf('DEMO-%03d', $i), 'admitted_on' => $term->starts_on]);
            Enrolment::factory()->create(['learner_id' => $learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id, 'started_on' => $term->starts_on]);
        }

        foreach ([['Demo opener', AssessmentType::Opener, 'submitted'], ['Demo mid-term', AssessmentType::MidTerm, 'draft']] as $a => [$title, $type, $status]) {
            $assessment = Assessment::query()->create(['term_id' => $term->id, 'allocation_id' => $allocation->id, 'grading_scheme_id' => $scheme->id, 'type' => $type, 'title' => $title, 'out_of' => 30]);
            $assessment->forceFill(['status' => $status])->save();

            foreach ($learners as $i => $learner) {
                $score = (string) (8 + (($i * 7 + $a * 3) % 23));
                $graded = $grading->outOf($scheme->definition, $score, 30);
                if ($graded['status'] !== 'graded') {
                    throw new RuntimeException('The demo scheme could not grade a demo mark.');
                }
                AssessmentResult::query()->create([
                    'assessment_id' => $assessment->id, 'learner_id' => $learner->id, 'score' => $score,
                    'percent' => $graded['rounded'], 'level' => $graded['band'], 'points' => $graded['points'], 'revision' => 1,
                ]);
            }
        }

        foreach ([['Demo: works well with others.', 'Mfano: anashirikiana vyema na wenzake.'], ['Demo: should read more at home.', 'Mfano: asome zaidi nyumbani.']] as [$english, $kiswahili]) {
            CommentBankEntry::query()->create(['text_en' => $english, 'text_sw' => $kiswahili]);
        }

        NationalResult::query()->create(['learner_id' => $learners[0]->id, 'exam' => 'kpsea', 'year' => $class->academicYear->year - 1, 'subject' => 'Demo subject', 'level' => 'ME', 'score' => '62']);
    }

    /** @param  array<string, mixed>  $template */
    private function scheme(array $template): GradingScheme
    {
        $family = (string) Str::ulid();
        $name = 'Demo scheme (unverified)';
        $scheme = GradingScheme::query()->create([
            'family_id' => $family, 'version' => 1, 'name' => $name, 'template_id' => 'cbc-8-level-kjsea',
            'definition' => array_merge($template, ['id' => strtolower($family), 'name' => $name, 'status' => 'draft', 'source' => 'Demo data']),
        ]);
        $scheme->forceFill(['published_at' => now()])->save();

        return $scheme;
    }
}
