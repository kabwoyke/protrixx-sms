<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Calendar\Index;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake('local');
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->users = [];
    foreach (['Principal', 'Bursar', 'Parent / Guardian'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
    $this->actingAs($this->users['Principal']);

    $this->year = AcademicYear::factory()->create(['year' => 2031]);
    Term::factory()->create(['academic_year_id' => $this->year->id]);
});

afterEach(fn () => Tenancy::clear());

it('shows the term dates and takes entries within the year, once each', function (): void {
    Livewire::test(Index::class)->set('year', $this->year->id)
        ->assertSee('Term 1 opens')->assertSee('Term 1 closes')
        ->set('title', 'Sports day')->set('startsOn', '2030-03-01')->call('save')->assertHasErrors('starts_on')
        ->set('startsOn', '2031-03-01')->call('save')->assertHasNoErrors()->assertSee('Sports day')
        ->set('title', 'Sports day')->set('startsOn', '2031-03-01')->call('save')->assertHasErrors('title');

    $event = CalendarEvent::query()->sole();
    expect($event->ends_on->toDateString())->toBe('2031-03-01');

    Livewire::test(Index::class)->set('year', $this->year->id)->call('delete', $event->id);
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('checks a sheet without writing, then adds only the new good rows', function (): void {
    $csv = UploadedFile::fake()->createWithContent('calendar.csv', implode("\n", [
        'kind,title,starts_on,ends_on',
        'holiday,Test holiday,2031-05-01,',
        'exam_window,Test exams,2031-03-10,2031-03-14',
        'holiday,Test holiday,2031-05-01,',
        'party,Wrong kind,2031-05-02,',
    ]));

    $screen = Livewire::test(Index::class)->set('year', $this->year->id)->set('file', $csv)->call('check')->assertHasNoErrors()->assertSee('Add 2 new entries');
    expect(CalendarEvent::query()->count())->toBe(0);

    $screen->call('import')->assertSee('2 entries added')->call('check');
    expect(CalendarEvent::query()->count())->toBe(2)
        ->and(collect($screen->get('report'))->pluck('status')->all())->toBe(['exists', 'exists', 'exists', 'error']);
});

it('lets all staff read, only some change, and parents neither', function (): void {
    $this->actingAs($this->users['Bursar']);
    Livewire::test(Index::class)->assertOk()->assertDontSee('Add an entry')
        ->set('title', 'X')->set('startsOn', '2031-01-10')->call('save')->assertForbidden();

    $this->actingAs($this->users['Parent / Guardian']);
    Livewire::test(Index::class)->assertForbidden();
});
