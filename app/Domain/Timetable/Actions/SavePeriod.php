<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\TimetableLesson;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** A term's periods: they never overlap, and one with lessons in it cannot go or become a break. */
final class SavePeriod
{
    /**
     * @param  array<string, mixed>  $input  name, starts_at, ends_at (HH:MM), is_break
     *
     * @throws ValidationException
     */
    public function handle(Term $term, array $input, ?Period $period = null): Period
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);
        abort_if($period !== null && $period->term_id !== $term->id, 404);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:40'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'is_break' => ['boolean'],
        ])->validate();

        return DB::transaction(function () use ($term, $data, $period): Period {
            Term::query()->whereKey($term->id)->lockForUpdate()->firstOrFail();

            $overlaps = Period::query()->where('term_id', $term->id)->when($period !== null, fn ($q) => $q->whereKeyNot($period?->id))
                ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists();
            if ($overlaps) {
                throw ValidationException::withMessages(['starts_at' => __('ui.timetable.errors.overlap')]);
            }
            if (($data['is_break'] ?? false) && $period !== null && TimetableLesson::query()->where('period_id', $period->id)->exists()) {
                throw ValidationException::withMessages(['is_break' => __('ui.timetable.errors.period_in_use')]);
            }

            $period ??= new Period(['term_id' => $term->id]);
            $period->fill($data)->save();

            return $period;
        });
    }

    public function delete(Period $period): void
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);

        if (TimetableLesson::query()->where('period_id', $period->id)->exists()) {
            throw ValidationException::withMessages(['periods' => __('ui.timetable.errors.period_in_use')]);
        }

        $period->delete();
    }

    /** Gives a term with no periods the same day as another term. */
    public function copy(Term $from, Term $to): int
    {
        Gate::authorize(PermissionCatalogue::TIMETABLE_MANAGE);

        return DB::transaction(function () use ($from, $to): int {
            Term::query()->whereKey($to->id)->lockForUpdate()->firstOrFail();
            if (Period::query()->where('term_id', $to->id)->exists()) {
                throw ValidationException::withMessages(['periods' => __('ui.timetable.errors.has_periods')]);
            }

            $periods = Period::query()->where('term_id', $from->id)->get();
            foreach ($periods as $period) {
                Period::query()->create(['term_id' => $to->id] + $period->only(['name', 'starts_at', 'ends_at', 'is_break']));
            }

            return $periods->count();
        });
    }
}
