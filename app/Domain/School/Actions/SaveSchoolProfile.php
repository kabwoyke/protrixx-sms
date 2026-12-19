<?php

declare(strict_types=1);

namespace App\Domain\School\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Enums\Ownership;
use App\Domain\School\Enums\Residence;
use App\Domain\School\Enums\SchoolLevel;
use App\Support\Phone\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves the current school's profile. Identifiers (UIC, KNEC, NEMIS) are optional: a new school
 * may not have been issued them yet. Only fields passed in are validated and written.
 */
final class SaveSchoolProfile
{
    private const IDENTIFIER = ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/ ]+$/'];

    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'ownership' => ['required', Rule::enum(Ownership::class)],
            'residence' => ['required', Rule::enum(Residence::class)],
            'levels' => ['required', 'array', 'min:1'],
            'levels.*' => ['string', 'distinct', Rule::enum(SchoolLevel::class)],
            'county' => ['required', 'string', Rule::in((array) config('kenya.counties'))],
            'sub_county' => ['nullable', 'string', 'max:80'],
            'uic' => self::IDENTIFIER,
            'knec_code' => self::IDENTIFIER,
            'nemis_code' => self::IDENTIFIER,
            'motto' => ['nullable', 'string', 'max:120'],
            'postal_address' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'contact_email' => ['nullable', 'email:rfc', 'max:120'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input): Tenant
    {
        $data = Validator::make($input, self::rules())->validate();

        if (($data['contact_phone'] ?? null) !== null && $data['contact_phone'] !== '') {
            $phone = PhoneNumber::normalize((string) $data['contact_phone']);

            if ($phone === null) {
                throw ValidationException::withMessages(['contact_phone' => __('validation.phone', ['attribute' => 'phone number'])]);
            }

            $data['contact_phone'] = $phone;
        }

        foreach (['sub_county', 'uic', 'knec_code', 'nemis_code', 'motto', 'postal_address', 'contact_phone', 'contact_email'] as $optional) {
            $data[$optional] = ($data[$optional] ?? '') === '' ? null : trim((string) $data[$optional]);
        }

        $data['levels'] = array_values(array_map(fn (SchoolLevel $level): string => $level->value, array_filter(SchoolLevel::cases(), fn (SchoolLevel $level): bool => in_array($level->value, $data['levels'], true))));

        return DB::transaction(function () use ($data): Tenant {
            $school = Tenant::current();
            $before = array_intersect_key($school->attributesToArray(), $data);

            $school->forceFill($data + ['onboarding_step' => max($school->onboarding_step, 2)])->save();

            (new SyncLevels)->handle($data['levels']);

            $this->audit->handle('school.profile_updated', $school, $this->plain($before), $this->plain($data));

            return $school;
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function plain(array $values): array
    {
        return array_map(fn (mixed $v): mixed => $v instanceof \BackedEnum ? $v->value : $v, $values);
    }
}
