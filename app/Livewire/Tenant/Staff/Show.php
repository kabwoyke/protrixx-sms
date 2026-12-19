<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Staff;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Staff\Actions\SaveStaffProfile;
use App\Domain\Staff\EmploymentType;
use App\Domain\Staff\Models\StaffContract;
use App\Domain\Staff\Models\StaffProfile;
use App\Domain\Staff\Models\StaffQualification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    #[Locked]
    public string $membershipId = '';

    public string $employment_type = 'bom';

    public string $tsc_no = '';

    public string $job_title = '';

    public string $joined_on = '';

    public string $subjects = '';

    public string $q_title = '';

    public string $q_institution = '';

    public string $q_year = '';

    public string $c_starts = '';

    public string $c_ends = '';

    public string $c_note = '';

    public bool $saved = false;

    public function mount(SchoolMembership $membership): void
    {
        abort_unless(Gate::any([P::STAFF_VIEW, P::STAFF_MANAGE]), 403);
        $this->membershipId = $membership->id;
        $profile = $this->profile();

        if ($profile !== null) {
            $this->fill([
                'employment_type' => $profile->employment_type->value, 'tsc_no' => (string) $profile->tsc_no, 'job_title' => (string) $profile->job_title,
                'joined_on' => (string) $profile->joined_on?->toDateString(), 'subjects' => implode(', ', $profile->subjects ?? []),
            ]);
        }
    }

    public function save(SaveStaffProfile $save): void
    {
        $save->handle($this->membership(), $this->only(['employment_type', 'tsc_no', 'job_title', 'joined_on', 'subjects']));
        $this->saved = true;
    }

    public function addQualification(): void
    {
        $profile = $this->managedProfile();
        $this->validate([
            'q_title' => ['required', 'string', 'max:120'],
            'q_institution' => ['nullable', 'string', 'max:120'],
            'q_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
        ]);

        StaffQualification::query()->create(['staff_profile_id' => $profile->id, 'title' => $this->q_title, 'institution' => $this->q_institution ?: null, 'year_obtained' => $this->q_year === '' ? null : (int) $this->q_year]);
        $this->reset('q_title', 'q_institution', 'q_year');
    }

    public function removeQualification(string $id): void
    {
        StaffQualification::query()->where('staff_profile_id', $this->managedProfile()->id)->findOrFail($id)->delete();
    }

    public function addContract(): void
    {
        $profile = $this->managedProfile();
        $this->validate([
            'c_starts' => ['required', 'date_format:Y-m-d'],
            'c_ends' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:c_starts'],
            'c_note' => ['nullable', 'string', 'max:200'],
        ]);

        StaffContract::query()->create(['staff_profile_id' => $profile->id, 'starts_on' => $this->c_starts, 'ends_on' => $this->c_ends ?: null, 'note' => $this->c_note ?: null]);
        $this->reset('c_starts', 'c_ends', 'c_note');
    }

    public function removeContract(string $id): void
    {
        StaffContract::query()->where('staff_profile_id', $this->managedProfile()->id)->findOrFail($id)->delete();
    }

    public function render(): View
    {
        abort_unless(Gate::any([P::STAFF_VIEW, P::STAFF_MANAGE]), 403);
        $membership = $this->membership()->load('user.roles');

        return view('livewire.tenant.staff.show', [
            'membership' => $membership,
            'profile' => $this->profile()?->load(['qualifications', 'contracts']),
            'types' => EmploymentType::cases(),
            'canManage' => Gate::allows(P::STAFF_MANAGE),
        ])->title($membership->user->name ?? __('ui.staff.title'));
    }

    private function membership(): SchoolMembership
    {
        return SchoolMembership::query()->findOrFail($this->membershipId);
    }

    private function profile(): ?StaffProfile
    {
        return StaffProfile::query()->where('school_membership_id', $this->membershipId)->first();
    }

    private function managedProfile(): StaffProfile
    {
        abort_unless(Gate::allows(P::STAFF_MANAGE), 403);
        $profile = $this->profile();
        abort_if($profile === null, 404);

        return $profile;
    }
}
