<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Learners\Actions\SaveLearner;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    #[Locked]
    public ?string $learnerId = null;

    public string $first_name = '';

    public string $middle_name = '';

    public string $last_name = '';

    public string $gender = '';

    public string $date_of_birth = '';

    public string $admission_no = '';

    public string $upi = '';

    public string $knec_assessment_no = '';

    public string $birth_certificate_no = '';

    public string $county = '';

    /** @var list<string> */
    public array $special_needs = [];

    public string $previous_school = '';

    public string $admitted_on = '';

    public function mount(?Learner $learner = null): void
    {
        abort_unless(Gate::allows(P::LEARNERS_MANAGE), 403);

        if ($learner !== null && $learner->exists) {
            $this->learnerId = app(VisibleLearners::class)->query()->findOrFail($learner->id)->id;
            $this->fill([
                'first_name' => $learner->first_name, 'middle_name' => (string) $learner->middle_name, 'last_name' => $learner->last_name,
                'gender' => $learner->gender, 'date_of_birth' => $learner->date_of_birth->toDateString(), 'admission_no' => $learner->admission_no,
                'upi' => (string) $learner->upi, 'knec_assessment_no' => (string) $learner->knec_assessment_no, 'birth_certificate_no' => (string) $learner->birth_certificate_no,
                'county' => (string) $learner->county, 'special_needs' => $learner->special_needs ?? [], 'previous_school' => (string) $learner->previous_school,
                'admitted_on' => $learner->admitted_on === null ? '' : $learner->admitted_on->toDateString(),
            ]);
        }
    }

    public function save(SaveLearner $save): void
    {
        abort_unless(Gate::allows(P::LEARNERS_MANAGE), 403);

        $learner = $this->learnerId === null ? null : app(VisibleLearners::class)->query()->findOrFail($this->learnerId);
        $saved = $save->handle($this->only(['first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'admission_no', 'upi', 'knec_assessment_no', 'birth_certificate_no', 'county', 'special_needs', 'previous_school', 'admitted_on']), $learner);

        $this->redirectRoute('learners.show', $saved, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tenant.learners.form', [
            'counties' => (array) config('kenya.counties'),
            'needs' => (array) config('kenya.special_needs'),
        ])->title(__($this->learnerId === null ? 'ui.learners.add' : 'ui.learners.edit'));
    }
}
