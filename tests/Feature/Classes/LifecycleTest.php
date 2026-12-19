<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Classes\Actions\ApplyLifecycle;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Classes\Models\Level;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Livewire\Tenant\Classes\Show as ClassShow;
use App\Livewire\Tenant\Learners\Index as LearnerIndex;
use App\Livewire\Tenant\Learners\Lifecycle;
use App\Livewire\Tenant\Learners\Show as LearnerShow;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'life-a']);
    $this->b = Tenant::factory()->create(['slug' => 'life-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'life-a']);
    $this->users = [];
    $this->memberships = [];
    foreach (['Registrar', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        $this->memberships[$role] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }

    $this->y2030 = AcademicYear::factory()->create(['year' => 2030, 'starts_on' => '2030-01-06', 'ends_on' => '2030-10-25']);
    $this->y2031 = AcademicYear::factory()->create(['year' => 2031, 'starts_on' => '2031-01-05', 'ends_on' => '2031-10-24']);
    $four = Level::factory()->create(['code' => 'grade_4', 'name' => 'Grade 4', 'position' => 6]);
    $five = Level::factory()->create(['code' => 'grade_5', 'name' => 'Grade 5', 'position' => 7]);

    $class = fn (Level $level, AcademicYear $year, ?string $teacher = null): ClassGroup => ClassGroup::factory()->create([
        'level_id' => $level->id, 'academic_year_id' => $year->id, 'class_teacher_membership_id' => $teacher,
    ]);
    $this->four = $class($four, $this->y2030, $this->memberships['Class Teacher']->id);
    $this->five = $class($five, $this->y2030);
    $this->fourNext = $class($four, $this->y2031);
    $this->fiveNext = $class($five, $this->y2031);

    $this->learner = Learner::factory()->create(['first_name' => 'Amani', 'last_name' => 'Kamau']);
    $this->other = Learner::factory()->create(['first_name' => 'Baraka', 'last_name' => 'Otieno']);
    $this->actingAs($this->users['Registrar']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

/** @param list<Learner> $learners */
function lifecycle(LifecycleAction $action, array $learners, ?ClassGroup $target = null, string $on = '2030-01-06'): mixed
{
    return app(ApplyLifecycle::class)->handle($action, array_map(fn (Learner $l): string => $l->id, $learners), $target?->id, $on);
}

describe('enrolment and progression', function (): void {
    it('enrols, then moves within the year, keeping one enrolment and both history rows', function (): void {
        expect(lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four)->done)->toBe(1);
        expect(lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four)->skipped)->toBe([$this->learner->id => 'already_there']);
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->five);

        expect(Enrolment::query()->sole()->class_group_id)->toBe($this->five->id)
            ->and(LearnerStatusHistory::query()->orderBy('id')->pluck('action')->all())->toBe(['enrol', 'moved']);
    });

    it('promotes a whole class under one batch and explains who was left', function (): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);

        $result = lifecycle(LifecycleAction::Promote, [$this->learner, $this->other], $this->fiveNext, '2030-11-01');

        expect($result->done)->toBe(1)
            ->and($result->skipped)->toBe([$this->other->id => 'not_enrolled'])
            ->and(Enrolment::query()->where('academic_year_id', $this->y2030->id)->sole()->status)->toBe('completed')
            ->and(Enrolment::query()->where('academic_year_id', $this->y2030->id)->sole()->ended_on?->toDateString())->toBe('2030-10-25')
            ->and(Enrolment::query()->where('academic_year_id', $this->y2031->id)->sole()->started_on->toDateString())->toBe('2031-01-05')
            ->and(LearnerStatusHistory::query()->where('batch_id', $result->batchId)->count())->toBe(1);
    });

    it('refuses a move that is not what it says it is', function (LifecycleAction $action, string $target, string $reason): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);

        expect(lifecycle($action, [$this->learner], $this->{$target})->skipped)->toBe([$this->learner->id => $reason])
            ->and(Enrolment::query()->sole()->status)->toBe('active');
    })->with([
        'promote to the same level' => [LifecycleAction::Promote, 'fourNext', 'not_a_higher_level'],
        'promote within the year' => [LifecycleAction::Promote, 'five', 'not_a_later_year'],
        'repeat at a higher level' => [LifecycleAction::Repeat, 'fiveNext', 'not_same_level'],
    ]);

    it('repeats a year at the same level', function (): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);

        expect(lifecycle(LifecycleAction::Repeat, [$this->learner], $this->fourNext, '2030-11-01')->done)->toBe(1)
            ->and(Enrolment::query()->count())->toBe(2);
    });

    it('needs a class for the actions that place a learner', function (): void {
        expect(fn () => lifecycle(LifecycleAction::Enrol, [$this->learner]))->toThrow(ValidationException::class);
    });
});

describe('leaving and returning', function (): void {
    it('closes the enrolment and changes the status', function (LifecycleAction $action, string $status): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);
        lifecycle($action, [$this->learner], null, '2030-05-01');

        expect($this->learner->fresh()->status)->toBe($status)
            ->and(Enrolment::query()->sole()->status)->toBe($status)
            ->and(lifecycle(LifecycleAction::Enrol, [$this->learner], $this->five)->skipped)->toBe([$this->learner->id => 'not_active']);
    })->with([
        [LifecycleAction::TransferOut, 'transferred'],
        [LifecycleAction::Withdraw, 'withdrawn'],
        [LifecycleAction::Graduate, 'graduated'],
    ]);

    it('takes back a transferred learner into a class, but not a graduate', function (): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);
        lifecycle(LifecycleAction::TransferOut, [$this->learner]);
        lifecycle(LifecycleAction::Graduate, [$this->other]);

        $result = lifecycle(LifecycleAction::TransferIn, [$this->learner, $this->other], $this->five, '2030-05-01');

        expect($result->done)->toBe(1)
            ->and($result->skipped)->toBe([$this->other->id => 'not_away'])
            ->and($this->learner->fresh()->status)->toBe('active')
            ->and(Enrolment::query()->sole()->only(['class_group_id', 'status', 'ended_on']))->toBe(['class_group_id' => $this->five->id, 'status' => 'active', 'ended_on' => null]);
    });
});

describe('history', function (): void {
    it('cannot be rewritten or removed, except by the erasure path', function (): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);
        $row = LearnerStatusHistory::query()->sole();

        expect(fn () => $row->update(['note' => 'changed']))->toThrow(QueryException::class)
            ->and(fn () => $row->delete())->toThrow(QueryException::class);

        DB::statement('SET @protrixx_erasure = 1');
        $row->delete();
        DB::statement('SET @protrixx_erasure = NULL');

        expect(LearnerStatusHistory::query()->count())->toBe(0);
    });
});

describe('who may do it and see it', function (): void {
    it('is closed without lifecycle:manage', function (): void {
        $this->actingAs($this->users['Class Teacher']);

        expect(fn () => lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four))->toThrow(AuthorizationException::class);
        Livewire::test(ClassShow::class, ['classGroup' => $this->four])->assertDontSee('Enrol selected')->call('apply')->assertForbidden();
        Livewire::test(Lifecycle::class, ['learnerId' => $this->learner->id])->assertStatus(404);
    });

    it('shows a class teacher only their own class and its learners', function (): void {
        lifecycle(LifecycleAction::Enrol, [$this->learner], $this->four);
        lifecycle(LifecycleAction::Enrol, [$this->other], $this->five);
        $this->actingAs($this->users['Class Teacher']);

        Livewire::test(LearnerIndex::class)->assertSee('Kamau')->assertDontSee('Otieno');
        Livewire::test(LearnerShow::class, ['learner' => $this->learner])->assertOk();
        Livewire::test(LearnerShow::class, ['learner' => $this->other])->assertStatus(404);
        Livewire::test(ClassShow::class, ['classGroup' => $this->four])->assertSee('Kamau');
        Livewire::test(ClassShow::class, ['classGroup' => $this->five])->assertStatus(404);
    });

    it('cannot touch another school\'s learners or classes', function (): void {
        [$foreignLearner, $foreignClass] = Tenancy::run($this->b->id, fn () => [Learner::factory()->create(), ClassGroup::factory()->create()]);

        expect(lifecycle(LifecycleAction::Withdraw, [$foreignLearner])->done)->toBe(0)
            ->and(fn () => lifecycle(LifecycleAction::Enrol, [$this->learner], $foreignClass))->toThrow(ValidationException::class);
        Livewire::test(ClassShow::class, ['classGroup' => $foreignClass])->assertStatus(404);
        expect(Tenancy::run($this->b->id, fn () => $foreignLearner->fresh()->status))->toBe('active');
    });
});

describe('the screens', function (): void {
    it('enrols from the class page, then acts only on learners in that class', function (): void {
        Livewire::test(ClassShow::class, ['classGroup' => $this->four])
            ->call('enrol')->assertHasErrors('adding')
            ->set('adding', [$this->learner->id])
            ->call('enrol')->assertHasNoErrors()->assertSee('Done for 1')
            ->set('action', 'withdraw')
            ->set('selected', [$this->other->id])
            ->call('apply')->assertHasErrors('selected')
            ->call('selectAll')
            ->call('apply')->assertHasNoErrors();

        expect($this->learner->fresh()->status)->toBe('withdrawn')->and($this->other->fresh()->status)->toBe('active');
    });

    it('acts from the learner page and shows the history', function (): void {
        Livewire::test(Lifecycle::class, ['learnerId' => $this->learner->id])
            ->set('action', 'enrol')->set('targetClassId', $this->four->id)->set('effectiveOn', '2030-01-06')
            ->call('apply')->assertHasNoErrors()->assertSee('Enrolled')->assertSee('Grade 4, 2030');
    });
});
