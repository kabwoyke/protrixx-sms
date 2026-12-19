<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a role or changes its name and abilities. Only abilities from the catalogue are
 * accepted. Audited with the abilities before and after.
 */
final class SaveRole
{
    public function __construct(private readonly RecordAudit $audit, private readonly EnsureRolesStayManageable $guard, private readonly EnsureActorHoldsAbilities $escalation) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(?Role $role, string $name, array $permissions, ?User $actor = null): Role
    {
        SupportSession::forbid();

        $permissions = array_values(array_intersect(PermissionCatalogue::all(), $permissions));
        $already = $role === null ? [] : $role->permissions->pluck('name')->all();
        $this->escalation->handle($actor, array_values(array_diff($permissions, $already)));

        return DB::transaction(function () use ($role, $name, $permissions): Role {
            $hadManager = $this->guard->hasManager();
            $before = $role === null ? null : ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->sort()->values()->all()];

            $role ??= new Role(['guard_name' => PermissionCatalogue::GUARD]);
            $role->name = trim($name);
            $role->save();
            $role->syncPermissions($permissions);

            $this->guard->handle($hadManager);

            $this->audit->handle($before === null ? 'role.created' : 'role.updated', $role, $before, ['name' => $role->name, 'permissions' => collect($permissions)->sort()->values()->all()]);

            return $role;
        });
    }
}
