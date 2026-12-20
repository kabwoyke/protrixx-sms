<?php

declare(strict_types=1);

namespace App\Domain\Calendar;

use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** What a calendar entry must be, whether typed or imported. */
final class EventRules
{
    /** @param array<string, mixed> $input kind, title, starts_on, ends_on (empty means one day) */
    public static function validator(AcademicYear $year, array $input): ValidatorContract
    {
        $input['title'] = trim((string) ($input['title'] ?? ''));
        $input['kind'] = mb_strtolower(trim((string) ($input['kind'] ?? '')));
        $input['ends_on'] = ($input['ends_on'] ?? '') === '' ? ($input['starts_on'] ?? '') : $input['ends_on'];
        $inYear = ['required', 'date_format:Y-m-d', 'after_or_equal:'.$year->year.'-01-01', 'before_or_equal:'.$year->year.'-12-31'];

        return Validator::make($input, [
            'kind' => ['required', Rule::enum(EventKind::class)],
            'title' => ['required', 'string', 'max:120'],
            'starts_on' => $inYear,
            'ends_on' => [...$inYear, 'after_or_equal:starts_on'],
        ]);
    }
}
