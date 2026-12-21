<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\CreateAssessment;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Assessment\Roster;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Actions\SaveClassAllocations;
use App\Domain\Curriculum\Models\SelectionSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Assessment\Assessments;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies' => 'dos', 'Subject Teacher' => 'mine', 'Class Teacher' => 'other'] as $role => $key) {
        $user = User::factory()->create(['name' => 'Test '.$key]);
        $this->members[$key] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
    }

    $level = Level::factory()->create(['band' => 'junior', 'code' => 'grade_7']);
    $this->class = ClassGroup::factory()->create(['level_id' => $level->id]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id, 'starts_on' => '2031-01-06', 'ends_on' => '2031-04-04']);
    $this->allocation = SubjectAllocation::factory()->create(['class_group_id' => $this->class->id, 'teacher_membership_id' => $this->members['mine']->id]);
    $this->scheme = GradingScheme::factory()->published()->create();
    $this->actingAs($this->members['mine']->user);
});

function enrolForAssessment(string $admissionNo, array $enrolment = [], array $learner = []): Learner
{
    $test = test();
    $child = Learner::factory()->create(['admission_no' => $admissionNo] + $learner);
    Enrolment::factory()->create($enrolment + ['learner_id' => $child->id, 'class_group_id' => $test->class->id, 'academic_year_id' => $test->class->academic_year_id, 'started_on' => '2031-01-06']);

    return $child;
}

function makeAssessment(array $input = []): Assessment
{
    $test = test();

    return app(CreateAssessment::class)->handle($test->allocation, $input + ['term_id' => $test->term->id, 'grading_scheme_id' => $test->scheme->id, 'type' => 'end_term', 'title' => 'End of term', 'out_of' => 50]);
}

it('pins the scheme version it was created with', function (): void {
    $assessment = makeAssessment();

    expect($assessment->grading_scheme_id)->toBe($this->scheme->id)->and($assessment->out_of)->toBe(50);
});

it('refuses a draft scheme, a mark total on rubric work and a term of another year', function (): void {
    $draft = GradingScheme::factory()->create();
    $otherYear = Term::factory()->create();

    expect(fn () => makeAssessment(['grading_scheme_id' => $draft->id]))->toThrow(ValidationException::class)
        ->and(fn () => makeAssessment(['type' => 'formative']))->toThrow(ValidationException::class)
        ->and(fn () => makeAssessment(['term_id' => $otherYear->id]))->toThrow(ValidationException::class)
        ->and(fn () => makeAssessment(['out_of' => 1001]))->toThrow(ValidationException::class);
});

it('keeps a teacher to the subjects they are allocated', function (): void {
    $assessment = makeAssessment();
    $this->actingAs($this->members['other']->user);

    expect(fn () => makeAssessment(['title' => 'Another']))->toThrow(ModelNotFoundException::class)
        ->and(fn () => app(Roster::class)->for($assessment))->toThrow(ModelNotFoundException::class);
    Livewire::test(Assessments::class)->assertSee(__('ui.assessments.no_subjects'))->assertDontSee('End of term');
    Livewire::test(Assessments::class)->call('delete', $assessment->id)->assertNotFound();
});

it('gives the subject teacher names and admission numbers only, without opening learner records', function (): void {
    enrolForAssessment('A2', learner: ['first_name' => 'Baraka', 'middle_name' => null, 'last_name' => 'Test']);
    enrolForAssessment('A1', learner: ['first_name' => 'Akinyi', 'middle_name' => null, 'last_name' => 'Test']);

    $roster = app(Roster::class)->for(makeAssessment());

    expect(array_column($roster['learners'], 'name'))->toBe(['Akinyi Test', 'Baraka Test'])
        ->and(array_keys($roster['learners'][0]))->toBe(['id', 'admission_no', 'name'])
        ->and(app(VisibleLearners::class)->query()->count())->toBe(0);
});

it('lists who was in the class that term and leaves out restricted learners', function (): void {
    enrolForAssessment('STAYS');
    enrolForAssessment('LEFT-DURING', ['status' => 'transferred', 'ended_on' => '2031-02-01']);
    enrolForAssessment('LEFT-BEFORE', ['status' => 'transferred', 'started_on' => '2030-09-01', 'ended_on' => '2030-12-01']);
    enrolForAssessment('CAME-AFTER', ['started_on' => '2031-05-01']);
    enrolForAssessment('RESTRICTED')->forceFill(['processing_restricted_at' => now()])->save();

    $numbers = array_column(app(Roster::class)->for(makeAssessment())['learners'], 'admission_no');

    expect($numbers)->toEqualCanonicalizing(['STAYS', 'LEFT-DURING']);
});

it('lists only those who chose a subject that is chosen', function (): void {
    $chose = enrolForAssessment('CHOSE');
    $other = enrolForAssessment('OTHER');
    enrolForAssessment('NONE');
    foreach ([[$chose, $this->allocation->subject_id], [$other, Subject::factory()->create()->id]] as [$learner, $subjectId]) {
        $selection = SubjectSelection::factory()->create(['learner_id' => $learner->id]);
        SelectionSubject::factory()->create(['subject_selection_id' => $selection->id, 'subject_id' => $subjectId]);
    }

    $roster = app(Roster::class)->for(makeAssessment());

    expect(array_column($roster['learners'], 'admission_no'))->toBe(['CHOSE'])
        ->and($roster['without_choice'])->toBe(1);
});

it('will not let a subject with assessments be removed from the class', function (): void {
    makeAssessment();
    $this->actingAs($this->members['dos']->user);

    expect(fn () => app(SaveClassAllocations::class)->handle($this->class, [$this->allocation->subject_id => ['lessons' => 0]]))->toThrow(ValidationException::class)
        ->and(SubjectAllocation::query()->whereKey($this->allocation->id)->exists())->toBeTrue();
});

it('creates and deletes from the page', function (): void {
    Livewire::test(Assessments::class)
        ->set('title', 'Opener CAT')
        ->set('type', 'opener')
        ->set('outOf', '30')
        ->call('create')
        ->assertHasNoErrors()
        ->assertSee('Opener CAT')
        ->call('delete', Assessment::query()->sole()->id)
        ->assertDontSee('Opener CAT');
});

it('shows nothing of another school', function (): void {
    $other = Tenant::factory()->create();
    $foreign = Tenancy::run($other->id, fn () => Assessment::factory()->create(['title' => 'Foreign']));

    expect(fn () => app(Roster::class)->for($foreign))->toThrow(ModelNotFoundException::class);
    Livewire::test(Assessments::class, ['allocation' => $foreign->allocation_id])->assertDontSee('Foreign');
});
