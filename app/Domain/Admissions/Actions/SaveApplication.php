<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Models\Level;
use App\Support\Phone\PhoneNumber;
use App\Support\Tenancy\Tenancy;
use App\Support\Time\Clock;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Records a new application, or corrects one that has not been decided. */
final class SaveApplication
{
    /** The level whose intake asks for a pathway and subject combination. */
    public const SENIOR_INTAKE = 'grade_10';

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input, ?AdmissionApplication $application = null): AdmissionApplication
    {
        Gate::authorize(PermissionCatalogue::ADMISSIONS_MANAGE);

        if ($application !== null && ! $application->status->isOpen()) {
            throw ValidationException::withMessages(['status' => __('ui.admissions.closed')]);
        }

        $exists = fn (string $table) => Rule::exists($table, 'id')->where('tenant_id', Tenancy::current());
        $data = Validator::make($input, [
            'academic_year_id' => ['required', $exists('academic_years')],
            'level_id' => ['required', $exists('levels')],
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'gender' => ['required', Rule::in(['female', 'male'])],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:tomorrow'],
            'previous_school' => ['nullable', 'string', 'max:120'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_phone' => ['required', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email:rfc', 'max:120'],
            'relationship' => ['required', Rule::in((array) config('kenya.relationships'))],
            'preferred_language' => ['required', Rule::in(array_keys((array) config('protrixx.locales')))],
            'pathway' => ['nullable', Rule::in((array) config('kenya.pathways'))],
            'subject_combination' => ['nullable', 'string', 'max:120'],
        ])->validate();

        $phone = PhoneNumber::normalize((string) $data['guardian_phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['guardian_phone' => __('validation.phone', ['attribute' => 'phone number'])]);
        }
        $data['guardian_phone'] = $phone;

        foreach (['middle_name', 'previous_school', 'guardian_email', 'pathway', 'subject_combination'] as $optional) {
            $data[$optional] = ($data[$optional] ?? '') === '' ? null : trim((string) $data[$optional]);
        }
        if (Level::query()->whereKey($data['level_id'])->value('code') !== self::SENIOR_INTAKE) {
            $data['pathway'] = $data['subject_combination'] = null;
        }

        if ($application === null) {
            return AdmissionApplication::query()->create([...$data, 'applied_on' => Clock::display(now())->toDateString()]);
        }

        $application->fill($data)->save();

        return $application;
    }
}
