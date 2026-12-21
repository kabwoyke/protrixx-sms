<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Assessment\LearnerProgress;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Assessment\SchemeTemplates;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Assessment\NationalResults;
use App\Livewire\Tenant\Assessment\Progress;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'nat-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies' => 'dos', 'Class Teacher' => 'teacher'] as $role => $key) {
        $user = User::factory()->create(['name' => 'Test '.$key]);
        $this->members[$key] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
    }

    $this->learner = Learner::factory()->create(['admission_no' => 'N-001']);
    $this->actingAs($this->members['dos']->user);
});

function resultsCsv(string ...$lines): UploadedFile
{
    return UploadedFile::fake()->createWithContent('results.csv', implode("\n", ['admission_no,exam,year,subject,level,score', ...$lines]));
}

/** A submitted or draft mark for the learner, in a class of one level. */
function schoolMark(string $level, Subject $subject, string $percent, string $status = 'locked'): void
{
    $levelModel = Level::query()->where('code', $level)->first() ?? Level::factory()->create(['code' => $level, 'name' => $level, 'band' => 'junior']);
    $class = ClassGroup::query()->where('level_id', $levelModel->id)->first() ?? ClassGroup::factory()->create(['level_id' => $levelModel->id]);
    $allocation = SubjectAllocation::query()->where('class_group_id', $class->id)->where('subject_id', $subject->id)->first()
        ?? SubjectAllocation::factory()->create(['class_group_id' => $class->id, 'subject_id' => $subject->id]);
    $term = Term::query()->where('academic_year_id', $class->academic_year_id)->first() ?? Term::factory()->create(['academic_year_id' => $class->academic_year_id]);
    $assessment = Assessment::factory()->create(['allocation_id' => $allocation->id, 'term_id' => $term->id]);
    $assessment->forceFill(['status' => $status])->save();
    AssessmentResult::factory()->create(['assessment_id' => $assessment->id, 'learner_id' => test()->learner->id, 'percent' => $percent]);
}

it('adds one result, replaces it on a second entry and refuses a bad one', function (): void {
    $page = Livewire::test(NationalResults::class)->set('form.admission_no', 'N-001')->set('form.year', '2026')
        ->set('form.subject', 'Test Maths')->set('form.level', 'me')->call('save')->assertHasNoErrors()->assertSet('form.subject', '');
    $page->set('form.subject', 'test maths')->set('form.level', '')->set('form.score', '71')->call('save')->assertHasNoErrors();

    expect(NationalResult::query()->sole()->only(['subject', 'level', 'score']))->toBe(['subject' => 'Test Maths', 'level' => null, 'score' => '71']);

    $page->set('form.subject', 'X')->set('form.score', '101')->call('save')->assertHasErrors('form');
    $page->set('form.score', '50')->set('form.admission_no', 'nobody')->call('save')->assertHasErrors('form');
});

it('checks an import without writing, then writes the good rows', function (): void {
    $file = resultsCsv('N-001,KJSEA,2026,Test Maths,EE2,80', 'N-001,KJSEA,2026,Test Maths,EE2,81', 'N-999,KJSEA,2026,Test Maths,EE2,80', 'N-001,OTHER,2026,Test Art,EE2,');
    $page = Livewire::test(NationalResults::class)->set('file', $file)->call('check');

    expect(array_column($page->get('report'), 'status'))->toBe(['new', 'error', 'error', 'error'])->and(NationalResult::query()->count())->toBe(0);

    $page->call('import')->assertSet('imported', true);
    expect(NationalResult::query()->sole()->score)->toBe('80');

    $page->set('file', resultsCsv('N-001,kjsea,2026,Test Maths,EE2,80'))->call('check');
    expect($page->get('report')[0]['status'])->toBe('same');
});

it('is closed to class teachers', function (): void {
    $this->actingAs($this->members['teacher']->user);
    Livewire::test(NationalResults::class)->assertForbidden();
    Livewire::test(Progress::class, ['learner' => $this->learner->id])->assertForbidden();
});

it('weighs school marks, KPSEA and KJSEA as the scheme says, and fills in nothing', function (): void {
    $scheme = GradingScheme::factory()->published()->create(['definition' => app(SchemeTemplates::class)->all()['cbc-8-level-kjsea']]);
    $subject = Subject::factory()->create(['name' => 'Test Maths', 'band' => 'junior']);
    schoolMark('grade_7', $subject, '50');
    schoolMark('grade_7', $subject, '61');
    schoolMark('grade_8', $subject, '80', 'draft');
    foreach ([['kjsea', 'Test Maths', '70'], ['kpsea', 'Test A', '40'], ['kpsea', 'Test B', '50']] as [$exam, $name, $score]) {
        NationalResult::factory()->create(['learner_id' => $this->learner->id, 'exam' => $exam, 'subject' => $name, 'score' => $score]);
    }
    $progress = app(LearnerProgress::class);

    // The Grade 8 mark is still a draft, so school-based assessment is incomplete.
    expect($progress->history($this->learner->id))->toHaveCount(1)
        ->and($progress->history($this->learner->id)[0]['percent'])->toBe('55.5')
        ->and($progress->estimate($this->learner->id, $scheme)[0])->toMatchArray(['sba' => null, 'band' => null, 'missing' => ['sba']]);

    schoolMark('grade_8', $subject, '80');
    // 60% of 70, 20% of (55.5 + 80) / 2, 20% of 45 = 42 + 13.55 + 9 = 64.55, rounded to 65.
    expect($progress->estimate($this->learner->id, $scheme)[0])->toMatchArray(['sba' => '67.75', 'kpsea' => '45', 'score' => '65', 'band' => 'ME1']);

    Livewire::test(Progress::class, ['learner' => $this->learner->id])->assertSee('Test Maths')->assertSee('not an official');
});

it('includes national results in a data export, and erases them', function (): void {
    NationalResult::factory()->create(['learner_id' => $this->learner->id]);
    $results = app(LearnerResults::class);

    expect($results->exportRecords($this->learner->id)['national_results'])->toHaveCount(1)
        ->and($results->exists(collect([$this->learner->id])))->toBeTrue();
    $results->erase($this->learner->id);
    expect(NationalResult::query()->count())->toBe(0);
});
