<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Roles;

use App\Domain\Access\Actions\DeleteRole;
use App\Domain\Access\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public ?string $error = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Role::class);
    }

    public function delete(string $roleId, DeleteRole $delete): void
    {
        $role = Role::query()->findOrFail($roleId);
        $this->authorize('delete', $role);

        try {
            $delete->handle($role);
            $this->error = null;
        } catch (ValidationException $e) {
            $this->error = (string) collect($e->errors())->flatten()->first();
        }
    }

    public function render(): View
    {
        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('name')->get();

        return view('livewire.tenant.roles.index', ['roles' => $roles])->title(__('ui.roles.title'));
    }
}
