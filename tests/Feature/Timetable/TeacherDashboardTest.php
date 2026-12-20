<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Calendar\EventKind;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Livewire\Tenant\Dashboard;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    // A Monday morning in Nairobi.
    $this->travelTo('2031-02-03 06:00:00');
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $year = AcademicYear::factory()->create(['year' => 2031]);
    $term = Term::factory()->create(['academic_year_id' => $year->id]);
    $period = Period::factory()->create(['term_id' => $term->id]);

    $this->teachers = [];
    foreach (['Alpha', 'Beta'] as $name) {
        $user = User::factory()->create(['name' => $name]);
        $membership = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole('Subject Teacher');
        $allocation = SubjectAllocation::factory()->create([
            'class_group_id' => ClassGroup::factory()->create(['academic_year_id' => $year->id])->id,
            'subject_id' => Subject::factory()->create(['name' => "Subject of {$name}"])->id,
            'teacher_membership_id' => $membership->id,
        ]);
        TimetableLesson::factory()->create(['term_id' => $term->id, 'period_id' => $period->id, 'allocation_id' => $allocation->id, 'teacher_membership_id' => $membership->id]);
        $this->teachers[$name] = $user;
    }
    $this->actingAs($this->teachers['Alpha']);
});

afterEach(fn () => Tenancy::clear());

it('shows a teacher their own lessons today and subjects, and nobody else\'s', function (): void {
    Livewire::test(Dashboard::class)
        ->assertSee('08:00–08:40')->assertSee('Subject of Alpha')->assertDontSee('Subject of Beta')->assertDontSee('Coming soon');
});

it('shows no lessons on a holiday, and says why', function (): void {
    CalendarEvent::factory()->create(['academic_year_id' => AcademicYear::query()->sole()->id, 'kind' => EventKind::Holiday, 'title' => 'Fixture holiday']);

    Livewire::test(Dashboard::class)->assertSee('Fixture holiday')->assertDontSee('08:00–08:40');
});
