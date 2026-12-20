<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Calendar\EventKind;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Actions\LoadCatalogue;
use App\Domain\Curriculum\Models\CatalogueSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\Room;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Gives demo-primary classes, subjects, teachers, a timetable and a few calendar entries to click
 * through. Subject names come from the catalogue (STUB until real designs are supplied), and the
 * period times and dates are illustrative. Running it again adds nothing.
 */
class DemoAcademicsSeeder extends Seeder
{
    private const SCHOOL = 'demo-primary';

    private const PERIODS = [['Lesson 1', '08:00', '08:40', false], ['Lesson 2', '08:40', '09:20', false], ['Break', '09:20', '09:40', true], ['Lesson 3', '09:40', '10:20', false], ['Lesson 4', '10:20', '11:00', false]];

    public function run(LoadCatalogue $catalogue): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo data is for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        $catalogue->handle();
        $school = Tenant::query()->findOrFail(DemoSchoolsSeeder::tenantId(self::SCHOOL));

        Tenancy::run($school->id, function () use ($school): void {
            if (Subject::query()->exists()) {
                return;
            }

            DB::transaction(fn () => $this->school((array) $school->levels));
        });
    }

    /** @param list<string> $bands */
    private function school(array $bands): void
    {
        app(SyncLevels::class)->handle($bands);
        $year = AcademicYear::query()->where('year', (int) now()->year)->sole();

        foreach (CatalogueSubject::query()->whereIn('band', $bands)->whereNull('retired_at')->orderBy('band')->orderBy('code')->get() as $entry) {
            Subject::query()->create(['curriculum' => $entry->curriculum, 'band' => $entry->band, 'name' => $entry->name, 'catalogue_subject_id' => $entry->id]);
        }

        $teachers = array_map(fn (string $role): string => $this->membership($role), ['class_teacher', 'subject_teacher']);
        $classes = [];
        foreach (Level::query()->whereIn('band', $bands)->orderBy('position')->get() as $level) {
            $classes[] = ClassGroup::query()->firstOrCreate(['academic_year_id' => $year->id, 'level_id' => $level->id, 'stream_id' => null]);
        }
        $classes[0]->fill(['class_teacher_membership_id' => $teachers[0]])->save();

        // The first two classes get teachers: each demo teacher takes two subjects in each.
        foreach ($classes as $class) {
            $class->loadMissing('level');
            foreach (Subject::query()->where('band', $class->level->band)->orderBy('name')->get() as $i => $subject) {
                SubjectAllocation::query()->create([
                    'class_group_id' => $class->id, 'subject_id' => $subject->id, 'lessons_per_week' => 5,
                    'teacher_membership_id' => $class->is($classes[0]) ? $teachers[$i % 2] : null,
                ]);
            }
        }

        $this->timetable($year, $classes[0]);

        foreach ([[EventKind::ExamWindow, 'Demo exam week', '03-16', '03-20'], [EventKind::Event, 'Demo parents\' day', '06-12', '06-12']] as [$kind, $title, $from, $to]) {
            CalendarEvent::query()->create(['academic_year_id' => $year->id, 'kind' => $kind, 'title' => $title, 'starts_on' => "{$year->year}-{$from}", 'ends_on' => "{$year->year}-{$to}"]);
        }
    }

    /** The same illustrative week in every term, for one class. */
    private function timetable(AcademicYear $year, ClassGroup $class): void
    {
        $room = Room::query()->firstOrCreate(['name' => 'Demo Room 1']);
        $allocations = SubjectAllocation::query()->where('class_group_id', $class->id)->get()->values();

        foreach (Term::query()->where('academic_year_id', $year->id)->get() as $term) {
            $slot = 0;
            foreach (self::PERIODS as [$name, $starts, $ends, $break]) {
                $period = Period::query()->create(['term_id' => $term->id, 'name' => $name, 'starts_at' => $starts, 'ends_at' => $ends, 'is_break' => $break]);
                if ($break) {
                    continue;
                }
                foreach (range(1, 5) as $day) {
                    $allocation = $allocations[($day - 1 + $slot) % $allocations->count()];
                    TimetableLesson::query()->create([
                        'term_id' => $term->id, 'day' => $day, 'period_id' => $period->id, 'allocation_id' => $allocation->id,
                        'class_group_id' => $class->id, 'teacher_membership_id' => $allocation->teacher_membership_id, 'room_id' => $room->id,
                    ]);
                }
                $slot++;
            }
        }
    }

    private function membership(string $role): string
    {
        return SchoolMembership::query()->whereHas('user', fn ($q) => $q->where('email', DemoSchoolsSeeder::email(self::SCHOOL, $role)))->sole()->id;
    }
}
