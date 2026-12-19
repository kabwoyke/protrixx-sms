<?php

declare(strict_types=1);

namespace App\Domain\School\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Saves one academic year and its three terms. Every date is entered by the school; nothing is
 * assumed. Terms must be in order, inside the year and must not overlap. Saving a year that
 * already exists replaces its terms.
 */
final class SaveAcademicYear
{
    public const TERMS = 3;

    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array<int, array{starts_on?: string|null, ends_on?: string|null}>  $terms  keyed 1 to 3
     *
     * @throws ValidationException
     */
    public function handle(int $year, string $startsOn, string $endsOn, array $terms): AcademicYear
    {
        $rules = ['year' => ['required', 'integer', 'between:2000,2100'], 'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on']];
        foreach (range(1, self::TERMS) as $n) {
            $rules["terms.{$n}.starts_on"] = ['required', 'date_format:Y-m-d'];
            $rules["terms.{$n}.ends_on"] = ['required', 'date_format:Y-m-d', "after:terms.{$n}.starts_on"];
        }

        $data = Validator::make(['year' => $year, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'terms' => $terms], $rules)->validate();
        $this->assertCalendarMakesSense($data);

        return DB::transaction(function () use ($data): AcademicYear {
            $existing = AcademicYear::query()->where('year', $data['year'])->first();
            $before = $existing === null ? null : $this->snapshot($existing);

            $academicYear = AcademicYear::query()->updateOrCreate(['year' => $data['year']], ['starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on']]);
            $academicYear->terms()->delete();
            foreach ($data['terms'] as $number => $dates) {
                $academicYear->terms()->create(['number' => $number, 'starts_on' => $dates['starts_on'], 'ends_on' => $dates['ends_on']]);
            }

            $school = Tenant::current();
            $school->forceFill(['onboarding_step' => max($school->onboarding_step, 4)])->save();

            $this->audit->handle('academic_year.saved', $academicYear, $before, $this->snapshot($academicYear->load('terms')));

            return $academicYear;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertCalendarMakesSense(array $data): void
    {
        $start = CarbonImmutable::parse($data['starts_on']);
        $end = CarbonImmutable::parse($data['ends_on']);
        $previousEnd = null;

        foreach (range(1, self::TERMS) as $n) {
            $termStart = CarbonImmutable::parse($data['terms'][$n]['starts_on']);
            $termEnd = CarbonImmutable::parse($data['terms'][$n]['ends_on']);

            if ($termStart->lt($start) || $termEnd->gt($end)) {
                throw ValidationException::withMessages(["terms.{$n}.starts_on" => __('ui.onboarding.errors.term_outside_year')]);
            }

            if ($previousEnd !== null && $termStart->lte($previousEnd)) {
                throw ValidationException::withMessages(["terms.{$n}.starts_on" => __('ui.onboarding.errors.terms_overlap')]);
            }

            $previousEnd = $termEnd;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(AcademicYear $year): array
    {
        return [
            'year' => $year->year,
            'starts_on' => $year->starts_on->toDateString(),
            'ends_on' => $year->ends_on->toDateString(),
            'terms' => $year->terms->mapWithKeys(fn ($t): array => [$t->number => [$t->starts_on->toDateString(), $t->ends_on->toDateString()]])->all(),
        ];
    }
}
