<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Classes\Actions\RunRollover;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Livewire\Tenant\Classes\Rollover;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'roll-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);

    $this->users = [];
    foreach (['Registrar', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
    $this->actingAs($this->users['Registrar']);

    $this->old = AcademicYear::factory()->create(['year' => 2026, 'starts_on' => '2026-01-05', 'ends_on' => '2026-11-27']);
    $this->new = AcademicYear::factory()->create(['year' => 2027, 'starts_on' => '2027-01-04', 'ends_on' => '2027-11-26']);
    $this->g1 = Level::factory()->create(['code' => 'g1', 'name' => 'Grade 1', 'band' => 'lower_primary', 'position' => 3]);
    $this->g2 = Level::factory()->create(['code' => 'g2', 'name' => 'Grade 2', 'band' => 'lower_primary', 'position' => 4]);
    // A legacy form sits above Grade 2 by position but is a different ladder.
    $form = Level::factory()->create(['code' => 'f1', 'name' => 'Form 1', 'band' => 'legacy', 'position' => 20]);
    $east = Stream::factory()->create(['name' => 'East']);

    $this->classOne = ClassGroup::factory()->create(['academic_year_id' => $this->old->id, 'level_id' => $this->g1->id, 'stream_id' => $east->id]);
    $this->classTwo = ClassGroup::factory()->create(['academic_year_id' => $this->old->id, 'level_id' => $this->g2->id, 'stream_id' => $east->id]);
});

afterEach(fn () => Tenancy::clear());

/** @return list<Learner> */
function enrol(ClassGroup $class, int $count): array
{
    return Learner::factory()->count($count)->create()->each(fn (Learner $l) => Enrolment::factory()->create([
        'learner_id' => $l->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id, 'started_on' => '2026-01-05',
    ]))->all();
}

function placeOf(Learner $learner): ?string
{
    return Enrolment::query()->with(['classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])->where('learner_id', $learner->id)->where('status', 'active')->first()?->classGroup->displayName();
}

it('promotes, repeats, graduates and leaves alone in one run, and does nothing the second time', function (): void {
    [$moves, $repeats, $stays] = enrol($this->classOne, 3);
    [$finishes] = enrol($this->classTwo, 1);

    $screen = Livewire::test(Rollover::class)
        ->assertSet('from', $this->old->id)->assertSet('to', $this->new->id)
        ->assertSee('Moves to Grade 2 East')->assertSee('Graduates')
        ->call('run')->assertHasErrors('classes')
        ->call('createClasses')->assertHasNoErrors()
        ->call('toggle', $this->classOne->id)->assertSee($repeats->admission_no)
        ->set("exceptions.{$repeats->id}", 'repeat')->set("exceptions.{$stays->id}", 'skip')
        ->call('run')->assertHasNoErrors()
        ->assertSet('result', ['promoted' => 1, 'repeated' => 1, 'graduated' => 1, 'skipped' => 1]);

    expect(placeOf($moves))->toBe('Grade 2 East')
        ->and(Enrolment::query()->where('learner_id', $moves->id)->where('status', 'active')->sole()->academic_year_id)->toBe($this->new->id)
        ->and(placeOf($repeats))->toBe('Grade 1 East')
        ->and($finishes->fresh()->status)->toBe('graduated')
        ->and(Enrolment::query()->where('learner_id', $stays->id)->where('status', 'active')->sole()->academic_year_id)->toBe($this->old->id);

    $screen->set("exceptions.{$stays->id}", 'skip')->call('run')->assertSet('result', ['promoted' => 0, 'repeated' => 0, 'graduated' => 0, 'skipped' => 1]);
});

it('refuses to roll backwards and is closed without the ability', function (): void {
    expect(fn () => app(RunRollover::class)->handle($this->new->id, $this->old->id, '2026-11-27'))->toThrow(ValidationException::class);

    Livewire::actingAs($this->users['Class Teacher'])->test(Rollover::class)->assertForbidden();
});
