<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Actions\ApplyLifecycle;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Actions\SaveGuardian;
use App\Domain\Learners\Actions\SaveLearner;
use App\Domain\Learners\Models\Learner;
use App\Support\Time\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Turns an application into a learner with a guardian, and optionally places them in a class, all
 * or nothing. The application is locked, so two people pressing "admit" make one learner.
 */
final class AdmitApplicant
{
    public function __construct(
        private readonly SaveLearner $learners,
        private readonly SaveGuardian $guardians,
        private readonly ApplyLifecycle $lifecycle,
    ) {}

    /**
     * @param  bool  $allowDuplicate  admit even though a learner with this name and birth date exists
     *
     * @throws ValidationException
     */
    public function handle(AdmissionApplication $application, ?string $classGroupId = null, bool $allowDuplicate = false): Learner
    {
        Gate::authorize(PermissionCatalogue::ADMISSIONS_MANAGE);

        return DB::transaction(function () use ($application, $classGroupId, $allowDuplicate): Learner {
            $application = AdmissionApplication::query()->lockForUpdate()->findOrFail($application->id);

            if (! $application->status->isOpen()) {
                throw ValidationException::withMessages(['status' => __('ui.admissions.closed')]);
            }

            $duplicate = Learner::query()->where('first_name', $application->first_name)->where('last_name', $application->last_name)
                ->whereDate('date_of_birth', $application->date_of_birth)->exists();
            if ($duplicate && ! $allowDuplicate) {
                throw ValidationException::withMessages(['duplicate' => __('ui.admissions.duplicate')]);
            }

            $class = $classGroupId === null ? null : ClassGroup::query()
                ->where('level_id', $application->level_id)->where('academic_year_id', $application->academic_year_id)->find($classGroupId);
            if ($classGroupId !== null && $class === null) {
                throw ValidationException::withMessages(['class' => __('ui.lifecycle.choose_class')]);
            }

            $today = Clock::display(now())->toDateString();
            $learner = $this->learners->handle([
                'first_name' => $application->first_name, 'middle_name' => $application->middle_name, 'last_name' => $application->last_name,
                'gender' => $application->gender, 'date_of_birth' => $application->date_of_birth->toDateString(),
                'previous_school' => $application->previous_school, 'admitted_on' => $today,
            ]);
            $this->guardians->handle($learner, [
                'name' => $application->guardian_name, 'phone' => $application->guardian_phone, 'email' => $application->guardian_email,
                'preferred_language' => $application->preferred_language, 'relationship' => $application->relationship,
                'is_primary_payer' => true, 'is_emergency_contact' => true,
            ]);

            if ($class !== null && $this->lifecycle->handle(LifecycleAction::Enrol, [$learner->id], $class->id, $today)->done !== 1) {
                throw ValidationException::withMessages(['class' => __('ui.lifecycle.choose_class')]);
            }

            $application->fill(['status' => ApplicationStatus::Admitted, 'decided_on' => $today, 'learner_id' => $learner->id])->save();

            return $learner;
        });
    }
}
