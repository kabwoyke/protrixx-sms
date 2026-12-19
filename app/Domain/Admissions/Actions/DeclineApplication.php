<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Support\Time\Clock;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class DeclineApplication
{
    /**
     * @throws ValidationException
     */
    public function handle(AdmissionApplication $application, ?string $reason): void
    {
        Gate::authorize(PermissionCatalogue::ADMISSIONS_MANAGE);

        if (! $application->status->isOpen()) {
            throw ValidationException::withMessages(['status' => __('ui.admissions.closed')]);
        }

        Validator::make(['decision_note' => $reason], ['decision_note' => ['nullable', 'string', 'max:200']])->validate();

        $application->fill(['status' => ApplicationStatus::Declined, 'decided_on' => Clock::display(now())->toDateString(), 'decision_note' => $reason === '' ? null : $reason])->save();
    }
}
