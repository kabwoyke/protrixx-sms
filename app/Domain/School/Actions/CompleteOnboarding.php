<?php

declare(strict_types=1);

namespace App\Domain\School\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Validation\ValidationException;

/** Marks set-up finished once the profile and at least one academic year exist. */
final class CompleteOnboarding
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(): Tenant
    {
        $school = Tenant::current();

        if ($school->ownership === null || $school->residence === null || $school->county === null || ($school->levels ?? []) === []) {
            throw ValidationException::withMessages(['profile' => __('ui.onboarding.errors.profile_incomplete')]);
        }

        if (! AcademicYear::query()->exists()) {
            throw ValidationException::withMessages(['calendar' => __('ui.onboarding.errors.calendar_missing')]);
        }

        if (! $school->isOnboarded()) {
            $school->forceFill(['onboarding_completed_at' => now()])->save();
            $this->audit->handle('school.onboarding_completed', $school);
        }

        return $school;
    }
}
