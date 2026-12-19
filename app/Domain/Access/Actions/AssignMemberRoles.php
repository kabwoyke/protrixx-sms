<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Models\Role;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Sets exactly which roles a member holds in the current school. Audited. */
final class AssignMemberRoles
{
    public function __construct(private readonly RecordAudit $audit, private readonly EnsureRolesStayManageable $guard, private readonly EnsureActorHoldsAbilities $escalation) {}

    /**
     * @param  list<string>  $roleIds  ids of roles of THIS school (others are ignored)
     */
    public function handle(SchoolMembership $membership, array $roleIds, ?User $actor = null): void
    {
        SupportSession::forbid();

        $user = User::query()->findOrFail($membership->user_id);
        $roles = Role::query()->with('permissions')->whereIn('id', $roleIds)->get();
        $held = $user->roles()->pluck('id')->all();
        $newAbilities = [];
        foreach ($roles as $role) {
            if (in_array($role->id, $held, true)) {
                continue;
            }
            foreach ($role->permissions as $permission) {
                $newAbilities[$permission->name] = $permission->name;
            }
        }
        $this->escalation->handle($actor, array_values($newAbilities));

        DB::transaction(function () use ($user, $roles): void {
            $hadManager = $this->guard->hasManager();
            $before = $user->roles()->pluck('name')->sort()->values()->all();
            $user->syncRoles($roles);
            $user->unsetRelation('roles');

            $this->guard->handle($hadManager);

            $this->audit->handle('member.roles_changed', $user, ['roles' => $before], ['roles' => $roles->pluck('name')->sort()->values()->all()]);
        });
    }
}
