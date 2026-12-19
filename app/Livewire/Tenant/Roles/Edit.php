<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Roles;

use App\Domain\Access\Actions\SaveRole;
use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Domain\Access\Exceptions\WouldLockOutSchool;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue;
use App\Support\Tenancy\Tenancy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    #[Locked]
    public ?string $roleId = null;

    public string $name = '';

    /** @var list<string> */
    public array $permissions = [];

    public function mount(?string $role = null): void
    {
        if ($role === null) {
            $this->authorize('create', Role::class);

            return;
        }

        $model = Role::query()->with('permissions')->findOrFail($role);
        $this->authorize('update', $model);

        $this->roleId = $model->id;
        $this->name = $model->name;
        $this->permissions = [];
        foreach ($model->permissions as $permission) {
            $this->permissions[] = (string) $permission->getAttribute('name');
        }
    }

    public function save(SaveRole $save): void
    {
        $role = $this->roleId === null ? null : Role::query()->findOrFail($this->roleId);
        $this->authorize($role === null ? 'create' : 'update', $role ?? Role::class);

        $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->where('tenant_id', Tenancy::id())->ignore($this->roleId)],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(PermissionCatalogue::all())],
        ]);

        try {
            $save->handle($role, $this->name, $this->permissions, Auth::guard('web')->user());
        } catch (CannotGrantMoreThanYouHold) {
            $this->addError('permissions', __('ui.roles.escalation'));

            return;
        } catch (WouldLockOutSchool) {
            $this->addError('permissions', __('ui.roles.lockout'));

            return;
        }

        session()->flash('status', __('ui.roles.saved'));
        $this->redirectRoute('roles.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tenant.roles.edit', ['groups' => PermissionCatalogue::groups()])
            ->title($this->roleId === null ? __('ui.roles.new') : __('ui.roles.edit'));
    }
}
