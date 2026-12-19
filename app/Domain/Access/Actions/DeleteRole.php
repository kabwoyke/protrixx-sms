<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Models\Role;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Deletes a role that nobody holds. Refuses otherwise, so people never silently lose access. */
final class DeleteRole
{
    public function __construct(private readonly RecordAudit $audit, private readonly EnsureRolesStayManageable $guard) {}

    public function handle(Role $role): void
    {
        SupportSession::forbid();

        if (User::role($role)->exists()) {
            throw ValidationException::withMessages(['role' => __('ui.roles.in_use')]);
        }

        DB::transaction(function () use ($role): void {
            $hadManager = $this->guard->hasManager();
            $before = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->sort()->values()->all()];
            $role->delete();
            $this->guard->handle($hadManager);
            $this->audit->handle('role.deleted', $role, $before);
        });
    }
}
