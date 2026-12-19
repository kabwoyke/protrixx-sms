<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Moves an open application to interview or placement, or updates its date and notes. */
final class ScheduleInterview
{
    /**
     * @throws ValidationException
     */
    public function handle(AdmissionApplication $application, string $date, ?string $notes): void
    {
        Gate::authorize(PermissionCatalogue::ADMISSIONS_MANAGE);

        if (! $application->status->isOpen()) {
            throw ValidationException::withMessages(['status' => __('ui.admissions.closed')]);
        }

        Validator::make(['interview_on' => $date, 'interview_notes' => $notes], [
            'interview_on' => ['required', 'date_format:Y-m-d'],
            'interview_notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $application->fill(['status' => ApplicationStatus::Interview, 'interview_on' => $date, 'interview_notes' => $notes === '' ? null : $notes])->save();
    }
}
