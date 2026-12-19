<?php

declare(strict_types=1);

namespace App\Domain\Staff\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Staff\EmploymentType;
use App\Domain\Staff\Models\StaffProfile;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creates or updates the employment record of one member of this school. */
final class SaveStaffProfile
{
    /**
     * @param  array<string, mixed>  $input  "subjects" is a comma-separated string
     *
     * @throws ValidationException
     */
    public function handle(SchoolMembership $membership, array $input): StaffProfile
    {
        Gate::authorize(PermissionCatalogue::STAFF_MANAGE);

        $data = Validator::make($input, self::rules($membership))->validate();

        foreach (['tsc_no', 'job_title', 'joined_on'] as $optional) {
            $data[$optional] = ($data[$optional] ?? '') === '' ? null : trim((string) $data[$optional]);
        }
        $subjects = array_values(array_unique(array_filter(array_map(trim(...), explode(',', (string) ($data['subjects'] ?? ''))))));
        $data['subjects'] = $subjects === [] ? null : $subjects;

        $profile = StaffProfile::query()->firstOrNew(['school_membership_id' => $membership->id]);
        $profile->fill($data)->save();

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?SchoolMembership $membership): array
    {
        $unique = Rule::unique('staff_profiles', 'tsc_no')->where('tenant_id', Tenancy::current());

        return [
            'tsc_no' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\/\-]+$/', $membership === null ? $unique : $unique->ignore($membership->id, 'school_membership_id')],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'job_title' => ['nullable', 'string', 'max:80'],
            'joined_on' => ['nullable', 'date_format:Y-m-d'],
            'subjects' => ['nullable', 'string', 'max:500'],
        ];
    }
}
