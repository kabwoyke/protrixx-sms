<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\Learner;
use App\Support\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a learner's bio-data. The admission number is generated in the school's
 * format unless the caller supplies one (migrating learners keep their old numbers). Status is not
 * accepted here: it changes only through the lifecycle actions.
 */
final class SaveLearner
{
    public function __construct(private readonly GenerateAdmissionNumber $admissionNumbers) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input, ?Learner $learner = null): Learner
    {
        $data = Validator::make($input, $this->rules($learner))->validate();

        foreach (['middle_name', 'upi', 'knec_assessment_no', 'birth_certificate_no', 'county', 'previous_school', 'admitted_on', 'admission_no'] as $optional) {
            $data[$optional] = ($data[$optional] ?? '') === '' ? null : trim((string) $data[$optional]);
        }
        $data['special_needs'] = array_values(array_unique($data['special_needs'] ?? [])) ?: null;

        return DB::transaction(function () use ($data, $learner): Learner {
            if ($learner === null) {
                $data['admission_no'] ??= $this->admissionNumbers->handle(CarbonImmutable::now()->year);

                return Learner::query()->create($data);
            }

            $data['admission_no'] ??= $learner->admission_no;
            $learner->fill($data)->save();

            return $learner;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Learner $learner): array
    {
        $unique = fn (string $column) => Rule::unique('learners', $column)->where('tenant_id', Tenancy::current())->ignore($learner?->id);
        $identifier = ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/ ]+$/'];

        return [
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'gender' => ['required', Rule::in(['female', 'male'])],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:tomorrow'],
            'admission_no' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\/]+$/', $unique('admission_no')],
            'upi' => [...$identifier, $unique('upi')],
            'knec_assessment_no' => [...$identifier, $unique('knec_assessment_no')],
            'birth_certificate_no' => [...$identifier, $unique('birth_certificate_no')],
            'county' => ['nullable', 'string', Rule::in((array) config('kenya.counties'))],
            'special_needs' => ['nullable', 'array'],
            'special_needs.*' => ['string', Rule::in((array) config('kenya.special_needs'))],
            'previous_school' => ['nullable', 'string', 'max:120'],
            'admitted_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
