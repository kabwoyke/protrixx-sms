<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Members;

use App\Domain\Access\Actions\AssignMemberRoles;
use App\Domain\Access\Actions\SetMembershipStatus;
use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Domain\Access\Exceptions\WouldLockOutSchool;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Platform\Models\SchoolMembership;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public ?string $editing = null;

    /** @var list<string> */
    public array $roleIds = [];

    public ?string $error = null;

    public function mount(): void
    {
        $this->ensureCanView();
    }

    public function edit(string $membershipId): void
    {
        $this->ensureCanManage();

        $membership = SchoolMembership::query()->with('user.roles')->findOrFail($membershipId);
        $user = $membership->user;
        abort_if($user === null, 404);

        $this->editing = $membership->id;
        $this->roleIds = [];
        foreach ($user->roles as $role) {
            $this->roleIds[] = (string) $role->getKey();
        }
        $this->error = null;
    }

    public function saveRoles(AssignMemberRoles $assign): void
    {
        $this->ensureCanManage();
        $membership = SchoolMembership::query()->findOrFail($this->editing);

        try {
            $assign->handle($membership, $this->roleIds, Auth::guard('web')->user());
            $this->editing = null;
            $this->error = null;
        } catch (CannotGrantMoreThanYouHold) {
            $this->error = __('ui.roles.escalation');
        } catch (WouldLockOutSchool) {
            $this->error = __('ui.roles.lockout');
        }
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->error = null;
    }

    public function setStatus(string $membershipId, string $status, SetMembershipStatus $setStatus): void
    {
        $this->ensureCanManage();
        abort_unless(in_array($status, ['active', 'suspended'], true), 422);

        try {
            $setStatus->handle(SchoolMembership::query()->findOrFail($membershipId), $status);
            $this->error = null;
        } catch (WouldLockOutSchool) {
            $this->error = __('ui.roles.lockout');
        }
    }

    public function render(): View
    {
        return view('livewire.tenant.members.index', [
            'memberships' => SchoolMembership::query()->with('user.roles')->get()->sortBy(fn (SchoolMembership $m): string => mb_strtolower($m->user->name ?? ''))->values(),
            'roles' => Role::query()->orderBy('name')->get(),
            'canManage' => Gate::allows(PermissionCatalogue::MEMBERS_MANAGE),
        ])->title(__('ui.members.title'));
    }

    private function ensureCanView(): void
    {
        abort_unless(Gate::any([PermissionCatalogue::MEMBERS_VIEW, PermissionCatalogue::MEMBERS_MANAGE]), 403);
    }

    private function ensureCanManage(): void
    {
        abort_unless(Gate::allows(PermissionCatalogue::MEMBERS_MANAGE), 403);
    }
}
