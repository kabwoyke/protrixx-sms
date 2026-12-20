<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Actions\ChooseSubjects;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Privacy\Actions\EraseLearner;
use App\Domain\Privacy\Actions\ExportLearnerData;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Livewire\Tenant\Curriculum\Pathways;
use App\Livewire\Tenant\Learners\SubjectChoice;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['levels' => ['senior']]);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);

    $this->principal = User::factory()->create();
    SchoolMembership::factory()->create(['user_id' => $this->principal->id]);
    $this->principal->assignRole('Principal');
    $this->actingAs($this->principal);
});

afterEach(fn () => Tenancy::clear());

function learnerAt(string $band, string $code): Learner
{
    $level = Level::factory()->create(['band' => $band, 'code' => $code]);
    $learner = Learner::factory()->create();
    Enrolment::factory()->create(['learner_id' => $learner->id, 'class_group_id' => ClassGroup::factory()->create(['level_id' => $level->id])->id]);

    return $learner;
}

/** @param list<string> $names */
function combination(string $name, array $names): SubjectCombination
{
    $ids = array_map(fn (string $n): string => Subject::factory()->create(['band' => 'senior', 'name' => $n])->id, $names);
    Livewire::test(Pathways::class)->set('offered', ['stem', 'arts_sports'])->call('saveOffered')
        ->set('name', $name)->set('pathway', 'stem')->set('subjectIds', $ids)->call('save')->assertHasNoErrors();

    return SubjectCombination::query()->where('name', $name)->sole();
}

it('only takes combinations in a pathway the school offers', function (): void {
    $subject = Subject::factory()->create(['band' => 'senior']);

    Livewire::test(Pathways::class)->set('name', 'Early')->set('pathway', 'stem')->set('subjectIds', [$subject->id])
        ->call('save')->assertHasErrors('pathway');
    expect(SubjectCombination::query()->count())->toBe(0);
});

it('keeps every change of a senior learner, and the subjects as they were chosen', function (): void {
    $first = combination('First', ['Alpha', 'Beta']);
    $second = combination('Second', ['Gamma']);
    $learner = learnerAt('senior', 'grade_10');

    $screen = Livewire::test(SubjectChoice::class, ['learnerId' => $learner->id])
        ->set('chosenOn', '2030-01-10')->set('combinationId', $first->id)->call('save')->assertHasNoErrors()
        ->set('chosenOn', '2030-01-09')->set('combinationId', $second->id)->call('save')->assertHasErrors('chosen_on')
        ->set('chosenOn', '2030-03-01')->set('reason', 'Family asked')->call('save')->assertHasNoErrors()
        ->assertSee('Family asked')->assertSee('Alpha, Beta');
    Livewire::test(Pathways::class)->call('edit', $first->id)->set('subjectIds', $second->subjects->modelKeys())->call('save');

    $history = SubjectSelection::query()->where('learner_id', $learner->id)->with('subjects')->orderBy('chosen_on')->get();
    expect($history)->toHaveCount(2)
        ->and($history[0]->ended_on?->toDateString())->toBe('2030-03-01')
        ->and($history[0]->subjects->pluck('name')->all())->toBe(['Alpha', 'Beta'])
        ->and($history[1]->ended_on)->toBeNull()
        ->and(AuditLog::query()->get()->toJson())->not->toContain('Family asked');
});

it('holds Forms 3 and 4 to the school\'s own minimum and maximum', function (): void {
    $learner = learnerAt('legacy', 'form_3');
    $ids = Subject::factory()->count(3)->create(['band' => 'legacy', 'curriculum' => '844'])->modelKeys();
    app(SetTenantSetting::class)->handle(SettingCatalogue::LEGACY_SUBJECTS_MIN, 2);
    app(SetTenantSetting::class)->handle(SettingCatalogue::LEGACY_SUBJECTS_MAX, 2);
    $choose = fn (array $subjects) => app(ChooseSubjects::class)->handle($learner, ['chosen_on' => '2030-01-10', 'subject_ids' => $subjects]);

    expect(fn () => $choose(array_slice($ids, 0, 1)))->toThrow(ValidationException::class)
        ->and(fn () => $choose($ids))->toThrow(ValidationException::class)
        ->and($choose(array_slice($ids, 0, 2))->subjects()->count())->toBe(2);
});

it('offers no choice below senior school or Form 3', function (string $band, string $code): void {
    $learner = learnerAt($band, $code);

    Livewire::test(SubjectChoice::class, ['learnerId' => $learner->id])->assertDontSee('Subject choice')
        ->call('save')->assertHasErrors('chosen_on');
})->with([['junior', 'grade_7'], ['legacy', 'form_2']]);

it('needs the ability to change, and another school\'s learner cannot be reached', function (): void {
    $learner = learnerAt('senior', 'grade_10');
    $foreign = Tenancy::run(Tenant::factory()->create()->id, fn () => Learner::factory()->create());

    expect(fn () => app(ChooseSubjects::class)->handle($foreign, ['chosen_on' => '2030-01-10']))->toThrow(ModelNotFoundException::class);

    $this->principal->syncRoles(['Proprietor']);
    expect(fn () => app(ChooseSubjects::class)->handle($learner, ['chosen_on' => '2030-01-10']))->toThrow(AuthorizationException::class);
});

it('is part of the learner\'s data: exported with them and erased with them', function (): void {
    $learner = learnerAt('senior', 'grade_10');
    app(ChooseSubjects::class)->handle($learner, ['chosen_on' => '2030-01-10', 'combination_id' => combination('First', ['Alpha'])->id]);

    expect(app(ExportLearnerData::class)->handle($learner)['subject_choices'][0]['subjects'])->toBe(['Alpha']);

    $request = DataSubjectRequest::factory()->create(['learner_id' => $learner->id, 'type' => RequestType::Erase]);
    app(EraseLearner::class)->handle($request, $learner->admission_no);

    expect(SubjectSelection::query()->count())->toBe(0);
});
