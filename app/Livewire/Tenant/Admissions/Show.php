<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Admissions;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Admissions\Actions\AdmitApplicant;
use App\Domain\Admissions\Actions\DeclineApplication;
use App\Domain\Admissions\Actions\ScheduleInterview;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Models\ClassGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    #[Locked]
    public string $applicationId = '';

    public string $interviewOn = '';

    public string $interviewNotes = '';

    public string $classGroupId = '';

    public bool $allowDuplicate = false;

    public string $declineReason = '';

    public function mount(AdmissionApplication $application): void
    {
        abort_unless(Gate::allows(P::ADMISSIONS_MANAGE), 403);
        $this->applicationId = $application->id;
        $this->interviewOn = (string) $application->interview_on?->toDateString();
        $this->interviewNotes = (string) $application->interview_notes;
    }

    public function schedule(ScheduleInterview $schedule): void
    {
        $schedule->handle($this->application(), $this->interviewOn, $this->interviewNotes);
    }

    public function admit(AdmitApplicant $admit): void
    {
        $classId = Gate::allows(P::LIFECYCLE_MANAGE) && $this->classGroupId !== '' ? $this->classGroupId : null;
        $admit->handle($this->application(), $classId, $this->allowDuplicate);
    }

    public function decline(DeclineApplication $decline): void
    {
        $decline->handle($this->application(), $this->declineReason);
    }

    public function render(): View
    {
        abort_unless(Gate::allows(P::ADMISSIONS_MANAGE), 403);
        $application = $this->application()->load(['level', 'academicYear', 'learner']);

        return view('livewire.tenant.admissions.show', [
            'application' => $application,
            'classes' => Gate::allows(P::LIFECYCLE_MANAGE) && $application->status->isOpen()
                ? ClassGroup::query()->with(['level', 'stream'])->where('level_id', $application->level_id)->where('academic_year_id', $application->academic_year_id)->get()
                : collect(),
        ])->title($application->fullName());
    }

    private function application(): AdmissionApplication
    {
        return AdmissionApplication::query()->findOrFail($this->applicationId);
    }
}
