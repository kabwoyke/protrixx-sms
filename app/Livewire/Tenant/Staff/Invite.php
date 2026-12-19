<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Staff;

use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Staff\Actions\InviteStaff;
use App\Domain\Staff\EmploymentType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Invite extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $employment_type = 'bom';

    public string $tsc_no = '';

    public string $job_title = '';

    public string $joined_on = '';

    public string $subjects = '';

    /** @var list<string> */
    public array $roleIds = [];

    public function mount(): void
    {
        $this->ensureAllowed();
    }

    public function invite(InviteStaff $invite): void
    {
        $this->ensureAllowed();

        try {
            $profile = $invite->handle($this->only(['name', 'email', 'phone', 'employment_type', 'tsc_no', 'job_title', 'joined_on', 'subjects']), $this->roleIds);
        } catch (CannotGrantMoreThanYouHold) {
            $this->addError('roleIds', __('ui.roles.escalation'));

            return;
        }

        session()->flash('staff', __($this->email === '' ? 'ui.staff.invited_phone' : 'ui.staff.invited_email'));
        $this->redirectRoute('staff.show', $profile->school_membership_id, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tenant.staff.invite', [
            'roles' => Role::query()->where(fn ($q) => $q->whereNull('template_key')->orWhereNotIn('template_key', ['parent', 'learner']))->orderBy('name')->get(),
            'types' => EmploymentType::cases(),
        ])->title(__('ui.staff.invite'));
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::allows(P::STAFF_MANAGE) && Gate::allows(P::MEMBERS_MANAGE), 403);
    }
}
