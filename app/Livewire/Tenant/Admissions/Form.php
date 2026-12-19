<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Admissions;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Admissions\Actions\SaveApplication;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    private const FIELDS = [
        'academic_year_id', 'level_id', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'previous_school',
        'guardian_name', 'guardian_phone', 'guardian_email', 'relationship', 'preferred_language', 'pathway', 'subject_combination',
    ];

    #[Locked]
    public ?string $applicationId = null;

    public string $academic_year_id = '';

    public string $level_id = '';

    public string $first_name = '';

    public string $middle_name = '';

    public string $last_name = '';

    public string $gender = '';

    public string $date_of_birth = '';

    public string $previous_school = '';

    public string $guardian_name = '';

    public string $guardian_phone = '';

    public string $guardian_email = '';

    public string $relationship = 'mother';

    public string $preferred_language = 'en';

    public string $pathway = '';

    public string $subject_combination = '';

    public function mount(?AdmissionApplication $application = null): void
    {
        abort_unless(Gate::allows(P::ADMISSIONS_MANAGE), 403);

        if ($application === null || ! $application->exists) {
            $this->academic_year_id = (string) AcademicYear::query()->orderByDesc('year')->value('id');

            return;
        }

        abort_unless($application->status->isOpen(), 404);
        $this->applicationId = $application->id;
        foreach (self::FIELDS as $field) {
            $value = $application->getAttribute($field);
            $this->{$field} = $field === 'date_of_birth' ? $application->date_of_birth->toDateString() : (string) $value;
        }
    }

    public function save(SaveApplication $save): void
    {
        $application = $this->applicationId === null ? null : AdmissionApplication::query()->findOrFail($this->applicationId);
        $saved = $save->handle($this->only(self::FIELDS), $application);

        $this->redirectRoute('admissions.show', $saved, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tenant.admissions.form', [
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'levels' => $levels = Level::query()->orderBy('position')->get(),
            'seniorIntake' => $levels->firstWhere('id', $this->level_id)?->code === SaveApplication::SENIOR_INTAKE,
            'pathways' => (array) config('kenya.pathways'),
            'relationships' => (array) config('kenya.relationships'),
            'languages' => (array) config('protrixx.locales'),
        ])->title(__($this->applicationId === null ? 'ui.admissions.new' : 'ui.admissions.edit'));
    }
}
