<?php

declare(strict_types=1);

namespace App\Domain\Calendar\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Calendar\EventRules;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class SaveEvent
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(AcademicYear $year, array $input, ?CalendarEvent $event = null): CalendarEvent
    {
        Gate::authorize(PermissionCatalogue::CALENDAR_MANAGE);
        abort_if($event !== null && $event->academic_year_id !== $year->id, 404);

        $data = EventRules::validator($year, $input)->validate();
        $event ??= new CalendarEvent(['academic_year_id' => $year->id]);

        try {
            $event->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['title' => __('ui.calendar.duplicate')]);
        }

        return $event;
    }

    public function delete(CalendarEvent $event): void
    {
        Gate::authorize(PermissionCatalogue::CALENDAR_MANAGE);

        $event->delete();
    }
}
