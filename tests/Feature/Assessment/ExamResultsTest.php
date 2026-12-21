<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\ExportExamResults;
use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\ResultsVisibility;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Livewire\Tenant\Assessment\ExamResultsPage;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

// SYNTHETIC: two bands, mean grade of both subjects. Test data only.
beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'results-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    foreach (['Director of Studies' => 'dos', 'Subject Teacher' => 'teacher', 'Class Teacher' => 'classTeacher', 'Principal' => 'head'] as $role => $key) {
        $user = User::factory()->create();
        $this->{$key.'Membership'} = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
    }

    $level = Level::factory()->create(['band' => 'legacy', 'name' => 'Form 4']);
    $this->east = ClassGroup::factory()->create(['level_id' => $level->id, 'class_teacher_membership_id' => $this->classTeacherMembership->id]);
    $this->west = ClassGroup::factory()->create(['level_id' => $level->id, 'academic_year_id' => $this->east->academic_year_id, 'stream_id' => Stream::factory()]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->east->academic_year_id]);

    $definition = GradingScheme::factory()->make()->definition;
    $definition['mean_grade'] = ['compulsory' => [], 'others' => 2, 'rounding' => 'half_up'];
    $this->scheme = GradingScheme::factory()->published()->create(['definition' => $definition]);

    $this->maths = Subject::factory()->create(['curriculum' => '844', 'band' => 'legacy', 'name' => 'Test Maths']);
    $this->art = Subject::factory()->create(['curriculum' => '844', 'band' => 'legacy', 'name' => 'Test Art']);
    foreach ([$this->east, $this->west] as $class) {
        foreach ([$this->maths, $this->art] as $subject) {
            SubjectAllocation::factory()->create(['class_group_id' => $class->id, 'subject_id' => $subject->id,
                'teacher_membership_id' => $subject->is($this->maths) && $class->is($this->west) ? $this->teacherMembership->id : null]);
        }
    }

    $this->learners = collect(['Amani' => $this->east, 'Baraka' => $this->east, 'Chiku' => $this->west, 'Dalila' => $this->west])
        ->map(fn (ClassGroup $class, string $name): array => ['learner' => Learner::factory()->create(['first_name' => $name]), 'class' => $class]);
    $this->actingAs($this->dos);
});

/** @param array<string, array{mixed, mixed}> $marks name => [maths, art]; 'AB' absent, 'EX' exempt */
function sitExam(string $name, array $marks, string $status = 'submitted'): Exam
{
    $exam = Exam::factory()->create(['name' => $name, 'term_id' => test()->term->id, 'level_id' => test()->east->level_id, 'grading_scheme_id' => test()->scheme->id]);

    foreach ([test()->maths, test()->art] as $position => $subject) {
        ExamSubject::factory()->create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'grading_scheme_id' => test()->scheme->id]);
        foreach ([test()->east, test()->west] as $class) {
            $allocation = SubjectAllocation::query()->where('class_group_id', $class->id)->where('subject_id', $subject->id)->firstOrFail();
            $sheet = Assessment::factory()->create(['exam_id' => $exam->id, 'paper_number' => 1, 'allocation_id' => $allocation->id, 'term_id' => test()->term->id,
                'grading_scheme_id' => test()->scheme->id, 'title' => $name, 'status' => AssessmentStatus::from($status)]);
            foreach (test()->learners as $key => $who) {
                $mark = $marks[$key][$position] ?? null;
                if ($who['class']->is($class) && $mark !== null) {
                    AssessmentResult::factory()->create(['assessment_id' => $sheet->id, 'learner_id' => $who['learner']->id,
                        'score' => is_int($mark) ? (string) $mark : null, 'is_absent' => $mark === 'AB', 'is_exempt' => $mark === 'EX']);
                }
            }
        }
    }

    return $exam;
}

/** @return array<string, array<string, mixed>> first name => row */
function rowsByName(Exam $exam, ?Exam $previous = null): array
{
    $rows = app(ExamResults::class)->for($exam, $previous)['rows'];

    return collect($rows)->keyBy(fn (array $r): string => explode(' ', $r['name'])[0])->all();
}

it('grades, ties and places learners in the class and the form', function (): void {
    $exam = sitExam('End', ['Amani' => [80, 60], 'Baraka' => [70, 70], 'Chiku' => [90, 80], 'Dalila' => [40, 30]]);

    $rows = rowsByName($exam);

    expect($rows['Chiku']['overall'])->toMatchArray(['grade' => 'HIGH', 'points' => '4', 'mean' => '2.0000', 'marks' => '170'])
        // Equal points and equal marks share a place, and the next is skipped.
        ->and(collect($rows)->map(fn (array $r) => $r['form_position'])->all())->toBe(['Amani' => 2, 'Baraka' => 2, 'Chiku' => 1, 'Dalila' => 4])
        ->and($rows['Amani']['class_position'])->toBe(1)->and($rows['Baraka']['class_position'])->toBe(1)->and($rows['Dalila']['class_position'])->toBe(2)
        ->and($rows['Amani']['subjects'][$this->maths->id])->toMatchArray(['marks' => '80', 'band' => 'HIGH', 'form_position' => 2, 'class_position' => 1]);

    expect(app(ExamResults::class)->for($exam)['means'][$this->maths->id]['form'])->toBe(['points' => '1.75', 'marks' => '70.00', 'count' => 4]);
});

it('keeps absent, exempt and unsubmitted apart from zero', function (): void {
    $exam = sitExam('End', ['Amani' => [80, 'AB'], 'Baraka' => [70, 'EX'], 'Chiku' => [0, 0]]);
    $rows = rowsByName($exam);

    expect($rows['Amani']['subjects'][$this->art->id])->toMatchArray(['status' => 'incomplete', 'absent' => true, 'marks' => null])
        ->and($rows['Amani']['overall']['status'])->toBe('incomplete')
        ->and($rows['Amani']['form_position'])->toBeNull()
        ->and($rows['Baraka']['subjects'][$this->art->id]['status'])->toBe('exempt')
        ->and($rows['Chiku']['overall']['status'])->toBe('graded')
        ->and($rows)->not->toHaveKey('Dalila');

    $draft = sitExam('Draft', ['Amani' => [80, 80]], 'draft');
    expect(app(ExamResults::class)->for($draft))->toMatchArray(['rows' => [], 'waiting' => 4]);
});

it('measures the change from an earlier exam and weights a combined one', function (): void {
    $cat = sitExam('CAT', ['Amani' => [40, 40], 'Chiku' => [90, 90]]);
    $end = sitExam('End', ['Amani' => [80, 60], 'Chiku' => [40, 'AB']]);

    expect(rowsByName($end, $cat)['Amani']['deviation'])->toBe(['mean' => '+1.0000', 'points' => '+2']);

    $combined = Exam::factory()->create(['kind' => ExamKind::Combined, 'term_id' => $this->term->id, 'level_id' => $this->east->level_id, 'grading_scheme_id' => $this->scheme->id,
        'components' => [['exam_id' => $cat->id, 'percent' => '30'], ['exam_id' => $end->id, 'percent' => '70']]]);
    $rows = rowsByName($combined);

    // 40 x 0.3 + 80 x 0.7 = 68 and 40 x 0.3 + 60 x 0.7 = 54
    expect($rows['Amani']['subjects'][$this->maths->id]['marks'])->toBe('68')
        ->and($rows['Amani']['subjects'][$this->art->id]['marks'])->toBe('54')
        ->and($rows['Chiku']['subjects'][$this->art->id]['status'])->toBe('incomplete');
});

it('leaves positions out when the school switches ranking off', function (): void {
    $exam = sitExam('End', ['Amani' => [80, 60]]);
    $this->actingAs($this->head);
    app(SetTenantSetting::class)->handle(SettingCatalogue::RANKING_844, false);

    $results = app(ExamResults::class)->for($exam);

    expect($results['ranked'])->toBeFalse()->and($results['rows'][0]['form_position'])->toBeNull();
});

it('shows a subject teacher their subject and a class teacher their class', function (): void {
    $exam = sitExam('End', ['Amani' => [80, 60], 'Chiku' => [90, 80]]);

    $this->actingAs($this->teacher);
    $seen = app(ResultsVisibility::class)->narrow(app(ExamResults::class)->for($exam));
    expect($seen['subjects'])->toBe([$this->maths->id => 'Test Maths'])
        ->and($seen['rows'])->toHaveCount(1)
        ->and($seen['rows'][0]['overall'])->toBeNull()
        ->and($seen['rows'][0]['form_position'])->toBeNull()
        ->and(array_keys($seen['means'][$this->maths->id]['classes']))->toBe([$this->west->id]);

    $this->actingAs($this->classTeacher);
    $seen = app(ResultsVisibility::class)->narrow(app(ExamResults::class)->for($exam));
    expect($seen['rows'])->toHaveCount(1)->and($seen['rows'][0]['overall']['grade'])->toBe('HIGH');

    $this->actingAs($this->teacher);
    $csv = app(ExportExamResults::class)->handle($exam);
    expect($csv[0])->toContain('Test Maths %')->not->toContain('Test Art %')->and($csv)->toHaveCount(2);
});

it('shows the results screen and downloads them, but not to another school', function (): void {
    $exam = sitExam('End', ['Amani' => [80, 60]]);

    Livewire::test(ExamResultsPage::class, ['exam' => $exam->id])->assertSee('Amani')->set('search', 'nobody')->assertDontSee('Amani');
    $this->get(route('exams.results.export', $exam->id))->assertOk()->assertDownload('exam-results.csv');

    $other = Tenant::factory()->create(['slug' => 'results-b']);
    (new ProvisionSchoolRoles)->handle($other);
    Tenancy::run($other->id, function () use ($exam): void {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole('Director of Studies');
        $this->actingAs($user);

        Livewire::test(ExamResultsPage::class, ['exam' => $exam->id])->assertStatus(404);
    });
});
