<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Staff;

use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Staff\Models\StaffProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    /** Roles that are family access, not employment. */
    private const FAMILY_ROLES = ['parent', 'learner'];

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(Gate::any([P::STAFF_VIEW, P::STAFF_MANAGE]), 403);
    }

    public function render(): View
    {
        abort_unless(Gate::any([P::STAFF_VIEW, P::STAFF_MANAGE]), 403);
        $term = mb_strtolower(trim($this->search));
        $family = Role::query()->whereIn('template_key', self::FAMILY_ROLES)->pluck('name')->all();
        $profiles = StaffProfile::query()->get()->keyBy('school_membership_id');

        return view('livewire.tenant.staff.index', [
            'memberships' => SchoolMembership::query()->with('user.roles')->get()
                ->filter(function (SchoolMembership $m) use ($family, $profiles, $term): bool {
                    $roles = $m->user?->roles->pluck('name')->all() ?? [];
                    $familyOnly = $roles !== [] && array_diff($roles, $family) === [] && ! $profiles->has($m->id);

                    return ! $familyOnly && ($term === '' || str_contains(mb_strtolower(($m->user->name ?? '').' '.($profiles->get($m->id)->tsc_no ?? '')), $term));
                })
                ->sortBy(fn (SchoolMembership $m): string => mb_strtolower($m->user->name ?? ''))->values(),
            'profiles' => $profiles,
            'canInvite' => Gate::allows(P::STAFF_MANAGE) && Gate::allows(P::MEMBERS_MANAGE),
        ])->title(__('ui.staff.title'));
    }
}
