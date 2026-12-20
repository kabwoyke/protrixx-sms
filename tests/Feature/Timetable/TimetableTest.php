<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Actions\SaveClassAllocations;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Actions\PlaceLesson;
use App\Domain\Timetable\Actions\SavePeriod;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\Room;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Livewire\Tenant\Timetable\Editor;
use App\Livewire\Tenant\Timetable\Setup;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $member = function (string $role): SchoolMembership {
        $user = User::factory()->create();
        $membership = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);

        return $membership;
    };
    $this->director = $member('Director of Studies');
    $this->teacher = $member('Subject Teacher');
    $this->actingAs($this->director->user);

    $year = AcademicYear::factory()->create();
    $this->term = Term::factory()->create(['academic_year_id' => $year->id]);
    $this->period = Period::factory()->create(['term_id' => $this->term->id]);
    [$this->east, $this->west] = ClassGroup::factory()->count(2)->sequence(
        fn ($s) => ['academic_year_id' => $year->id],
    )->create()->all();
    $this->room = Room::factory()->create();
});

afterEach(fn () => Tenancy::clear());

/** @param array<string, mixed> $values */
function allocated(ClassGroup $class, array $values = []): SubjectAllocation
{
    return SubjectAllocation::factory()->create(['class_group_id' => $class->id] + $values);
}

function place(object $test, SubjectAllocation $allocation, int $day = 1, ?Room $room = null): TimetableLesson
{
    return app(PlaceLesson::class)->handle($test->term, $allocation, $day, $test->period, $room);
}

function refusal(Closure $attempt): string
{
    try {
        $attempt();
    } catch (ValidationException $e) {
        return (string) collect($e->errors())->flatten()->first();
    }

    return '';
}

describe('clashes', function (): void {
    it('rejects a teacher who is already teaching then', function (): void {
        place($this, allocated($this->east, ['teacher_membership_id' => $this->teacher->id]));
        $other = allocated($this->west, ['teacher_membership_id' => $this->teacher->id]);

        expect(refusal(fn () => place($this, $other)))->toContain('teacher already teaches')
            ->and(refusal(fn () => place($this, $other, 2)))->toBe('')
            ->and(TimetableLesson::query()->count())->toBe(2);
    });

    it('rejects a second lesson for a class at the same time', function (): void {
        place($this, allocated($this->east));

        expect(refusal(fn () => place($this, allocated($this->east))))->toContain('class already has a lesson');
    });

    it('rejects a room that is already taken', function (): void {
        place($this, allocated($this->east), 1, $this->room);

        expect(refusal(fn () => place($this, allocated($this->west), 1, $this->room)))->toContain('room is already used');
    });

    it('lets subjects of one option block share a class slot, and nothing else', function (): void {
        $french = allocated($this->east, ['block' => 'Options', 'lessons_per_week' => 3]);
        place($this, $french);
        place($this, allocated($this->east, ['block' => 'Options']));

        expect(TimetableLesson::query()->count())->toBe(2)
            ->and(refusal(fn () => place($this, $french)))->toContain('class already has')
            ->and(refusal(fn () => place($this, allocated($this->east))))->toContain('class already has')
            ->and(refusal(fn () => place($this, allocated($this->east, ['block' => 'Other']))))->toContain('class already has');
    });

    it('is also rejected by the database itself', function (string $column): void {
        $first = place($this, allocated($this->east, ['teacher_membership_id' => $this->teacher->id]), 1, $this->room);
        $second = allocated($column === 'class_group_id' ? $this->east : $this->west);

        expect(fn () => TimetableLesson::query()->create([
            'term_id' => $this->term->id, 'day' => 1, 'period_id' => $this->period->id,
            'allocation_id' => $second->id, 'class_group_id' => $second->class_group_id,
            $column => $first->{$column},
        ]))->toThrow(UniqueConstraintViolationException::class);
    })->with(['teacher_membership_id', 'room_id', 'class_group_id']);

    it('stops a change of teacher or block that would cause one', function (): void {
        $subject = Subject::factory()->create(['band' => $this->west->level->band]);
        place($this, allocated($this->east, ['teacher_membership_id' => $this->teacher->id]));
        $west = allocated($this->west, ['subject_id' => $subject->id]);
        place($this, $west);
        $save = fn (string $teacher) => app(SaveClassAllocations::class)->handle($this->west, [$subject->id => ['teacher' => $teacher, 'lessons' => 4]]);

        expect(fn () => $save($this->teacher->id))->toThrow(ValidationException::class)
            ->and($west->fresh()->teacher_membership_id)->toBeNull();
    });
});

it('places no more lessons than the week allows, and none in a break', function (): void {
    $once = allocated($this->east, ['lessons_per_week' => 1]);
    place($this, $once);

    expect(refusal(fn () => place($this, $once, 2)))->toContain('Every lesson');

    $this->period->forceFill(['is_break' => true])->save();
    expect(refusal(fn () => place($this, allocated($this->west), 3)))->toContain('break');
});

it('keeps periods from overlapping and from disappearing under lessons', function (): void {
    $save = app(SavePeriod::class);

    expect(refusal(fn () => $save->handle($this->term, ['name' => 'P', 'starts_at' => '08:30', 'ends_at' => '09:00'])))->toContain('overlaps');
    place($this, allocated($this->east));
    expect(refusal(fn () => $save->delete($this->period)))->toContain('has lessons');

    $next = Term::factory()->create(['academic_year_id' => $this->term->academic_year_id, 'number' => 2]);
    expect($save->copy($this->term, $next))->toBe(1);
});

it('places, moves and removes from the editor, showing why a move is refused', function (): void {
    $allocation = allocated($this->east, ['teacher_membership_id' => $this->teacher->id]);
    place($this, allocated($this->west, ['teacher_membership_id' => $this->teacher->id]), 3);

    $screen = Livewire::test(Editor::class)->set('term', $this->term->id)->set('class', $this->east->id)
        ->call('place', $allocation->id, 1, $this->period->id)->assertHasNoErrors();
    $lesson = TimetableLesson::query()->where('allocation_id', $allocation->id)->sole();

    $screen->call('move', $lesson->id, 3, $this->period->id)->assertHasErrors('timetable')
        ->call('move', $lesson->id, 2, $this->period->id)->assertHasNoErrors()
        ->call('changeRoom', $lesson->id, $this->room->id);
    expect([$lesson->fresh()->day, $lesson->fresh()->room_id])->toBe([2, $this->room->id]);

    $screen->call('remove', $lesson->id);
    expect(TimetableLesson::query()->where('allocation_id', $allocation->id)->count())->toBe(0);
});

it('lets teachers look and print but not change', function (): void {
    Pdf::fake();
    $lesson = place($this, allocated($this->east, ['teacher_membership_id' => $this->teacher->id]), 1, $this->room);
    $this->actingAs($this->teacher->user);

    Livewire::test(Editor::class)->set('term', $this->term->id)->set('class', $this->east->id)
        ->assertDontSee('Place here')->call('remove', $lesson->id)->assertForbidden();
    Livewire::test(Setup::class)->assertForbidden();

    foreach (["class/{$this->east->id}", "teacher/{$this->teacher->id}", "room/{$this->room->id}"] as $path) {
        $this->get("http://{$this->school->slug}.".config('protrixx.central_domain')."/timetable/{$this->term->id}/{$path}")->assertOk();
    }
});
