<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\CreateExam;
use App\Domain\Assessment\Actions\DeleteAssessment;
use App\Domain\Assessment\Actions\DeleteExam;
use App\Domain\Assessment\Actions\SaveExamComponents;
use App\Domain\Assessment\Actions\SaveExamSubject;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Assessment\Exams;
use App\Livewire\Tenant\Assessment\ExamSetup;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'exam-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    foreach (['Director of Studies' => 'dos', 'Subject Teacher' => 'teacher'] as $role => $key) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
    }

    $this->form = Level::factory()->create(['band' => 'legacy', 'code' => 'form_4', 'name' => 'Form 4']);
    $this->class = ClassGroup::factory()->create(['level_id' => $this->form->id]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id]);
    $this->subject = Subject::factory()->create(['curriculum' => '844', 'band' => 'legacy', 'name' => 'Test Science']);
    SubjectAllocation::factory()->create(['class_group_id' => $this->class->id, 'subject_id' => $this->subject->id]);

    $definition = GradingScheme::factory()->make()->definition;
    $definition['mean_grade'] = ['compulsory' => [], 'others' => 1, 'rounding' => 'half_up'];
    $this->scheme = GradingScheme::factory()->published()->create(['definition' => $definition]);
    $this->actingAs($this->dos);
});

function makeExam(array $with = []): Exam
{
    return app(CreateExam::class)->handle($with + ['term_id' => test()->term->id, 'level_id' => test()->form->id, 'kind' => 'end_term', 'name' => 'End term', 'grading_scheme_id' => test()->scheme->id]);
}

/** @return list<array{name: string, out_of: string, weight: string}> */
function twoPapers(): array
{
    return [['name' => 'P1', 'out_of' => '80', 'weight' => ''], ['name' => 'P2', 'out_of' => '40', 'weight' => '']];
}

function setUpSubject(Exam $exam, array $with = []): ExamSubject
{
    return app(SaveExamSubject::class)->handle($exam, test()->subject, $with + ['grading_scheme_id' => test()->scheme->id, 'method' => 'sum', 'exam_role' => 'science', 'papers' => twoPapers()]);
}

it('makes one marks sheet per paper for each class that takes the subject', function (): void {
    $exam = makeExam();
    setUpSubject($exam);
    setUpSubject($exam);

    expect(Assessment::query()->where('exam_id', $exam->id)->orderBy('paper_number')->pluck('title')->all())->toBe(['End term · P1', 'End term · P2'])
        ->and(Assessment::query()->orderBy('paper_number')->pluck('out_of')->all())->toBe([80, 40])
        ->and($this->subject->refresh()->exam_role)->toBe('science');
});

it('rebuilds empty sheets when papers change, and refuses once marks are in', function (): void {
    $exam = makeExam();
    setUpSubject($exam);
    setUpSubject($exam, ['papers' => [['name' => 'P1', 'out_of' => '100', 'weight' => '']]]);
    expect(Assessment::query()->pluck('title')->all())->toBe(['End term']);

    AssessmentResult::factory()->create(['assessment_id' => Assessment::query()->sole()->id]);

    expect(fn () => setUpSubject($exam))->toThrow(ValidationException::class)
        ->and(fn () => app(DeleteExam::class)->handle($exam))->toThrow(ValidationException::class);
});

it('refuses weights that do not add to 100 and a sheet deleted by itself', function (): void {
    $exam = makeExam();
    expect(fn () => setUpSubject($exam, ['method' => 'weighted', 'papers' => [['name' => 'P1', 'out_of' => '80', 'weight' => '60'], ['name' => 'P2', 'out_of' => '40', 'weight' => '30']]]))
        ->toThrow(ValidationException::class);

    setUpSubject($exam);
    expect(fn () => app(DeleteAssessment::class)->handle(Assessment::query()->firstOrFail()))->toThrow(ValidationException::class);
});

it('weights other exams of the form, and protects the ones it uses', function (): void {
    $first = makeExam(['name' => 'CAT', 'kind' => 'cat']);
    $last = makeExam();
    $combined = makeExam(['name' => 'Term result', 'kind' => 'combined']);

    expect(fn () => app(SaveExamComponents::class)->handle($combined, [$first->id => '30', $last->id => '60']))->toThrow(ValidationException::class)
        ->and(fn () => app(SaveExamComponents::class)->handle($combined, [$combined->id => '100']))->toThrow(ValidationException::class);

    app(SaveExamComponents::class)->handle($combined, [$last->id => '70', $first->id => '30']);

    expect($combined->refresh()->components)->toBe([['exam_id' => $first->id, 'percent' => '30'], ['exam_id' => $last->id, 'percent' => '70']])
        ->and(fn () => app(DeleteExam::class)->handle($first))->toThrow(ValidationException::class);
});

it('sets an exam up from the screens', function (): void {
    Livewire::test(Exams::class)->set('name', 'Mock')->set('kind', 'mock')->call('create')->assertHasNoErrors()->assertRedirect();
    $exam = Exam::query()->sole();

    Livewire::test(ExamSetup::class, ['exam' => $exam->id])
        ->call('open', $this->subject->id)->set('form.exam_role', 'science')->call('saveSubject')->assertHasNoErrors();

    expect(Assessment::query()->where('exam_id', $exam->id)->count())->toBe(1);
});

it('is closed to teachers and to other schools', function (): void {
    $exam = makeExam();

    $this->actingAs($this->teacher);
    Livewire::test(Exams::class)->assertForbidden();
    Livewire::test(ExamSetup::class, ['exam' => $exam->id])->assertForbidden();

    $other = Tenant::factory()->create(['slug' => 'exam-b']);
    (new ProvisionSchoolRoles)->handle($other);
    Tenancy::run($other->id, function () use ($exam): void {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole('Director of Studies');
        $this->actingAs($user);

        Livewire::test(ExamSetup::class, ['exam' => $exam->id])->assertStatus(404);
    });
});
