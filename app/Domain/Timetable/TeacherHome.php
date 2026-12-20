<?php

declare(strict_types=1);

namespace App\Domain\Timetable;

use App\Domain\Calendar\EventKind;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Models\User;
use App\Support\Time\Clock;
use Illuminate\Support\Collection;

/**
 * What one teacher's home screen shows: today's lessons, the subjects they teach this year and the
 * classes they are class teacher of. Class and subject names only, no learner data.
 */
final class TeacherHome
{
    /**
     * @return array{lessons: Collection<int, TimetableLesson>, closed: string|null, allocations: Collection<int, SubjectAllocation>, classTeacherOf: Collection<int, ClassGroup>}
     */
    public function for(User $user): array
    {
        $today = Clock::display(now());
        $membershipId = SchoolMembership::query()->where('user_id', $user->id)->where('status', 'active')->value('id');
        $year = AcademicYear::query()->where('year', $today->year)->first();

        if ($membershipId === null || $year === null) {
            return ['lessons' => collect(), 'closed' => null, 'allocations' => collect(), 'classTeacherOf' => collect()];
        }

        $date = $today->toDateString();
        $term = Term::query()->where('academic_year_id', $year->id)->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->first();
        $holiday = CalendarEvent::query()->whereIn('kind', [EventKind::Holiday, EventKind::HalfTerm])
            ->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->value('title');
        $closed = $term === null ? (string) __('ui.teaching.no_term') : ($holiday === null ? null : (string) $holiday);

        return [
            'lessons' => $term === null || $closed !== null ? collect() : TimetableLesson::query()
                ->with(['allocation.subject', 'classGroup.level', 'classGroup.stream', 'room', 'period'])
                ->where('term_id', $term->id)->where('day', $today->dayOfWeekIso)->where('teacher_membership_id', $membershipId)->get()
                ->sortBy(fn (TimetableLesson $l): string => $l->period->starts_at)->values()->toBase(),
            'closed' => $closed,
            'allocations' => SubjectAllocation::query()->with(['subject', 'classGroup.level', 'classGroup.stream'])
                ->where('teacher_membership_id', $membershipId)->whereHas('classGroup', fn ($q) => $q->where('academic_year_id', $year->id))->get()
                ->sortBy(fn (SubjectAllocation $a): string => $a->classGroup->displayName().' '.$a->subject->name)->values()->toBase(),
            'classTeacherOf' => ClassGroup::query()->with(['level', 'stream'])->where('academic_year_id', $year->id)
                ->where('class_teacher_membership_id', $membershipId)->get()->toBase(),
        ];
    }
}
