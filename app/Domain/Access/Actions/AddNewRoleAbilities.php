<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Models\Permission;
use App\Domain\Access\Models\Role;
use App\Domain\Access\Models\RoleAbilityUpdate;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Access\RoleTemplates;
use App\Domain\Access\RoleUpdates;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gives a school's built-in roles the abilities introduced since it was set up, each batch once.
 * Only adds, only to built-in roles, and only what that role's template holds. System code: there
 * is no screen for it.
 */
final class AddNewRoleAbilities
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @return int how many batches were applied */
    public function handle(Tenant $school): int
    {
        return Tenancy::run($school->id, fn (): int => DB::transaction(function () use ($school): int {
            PermissionCatalogue::sync();

            $done = RoleAbilityUpdate::query()->pluck('batch')->all();
            $pending = array_diff_key(RoleUpdates::all(), array_flip($done));
            if ($pending === []) {
                return 0;
            }

            $ids = Permission::query()->pluck('id', 'name');
            $templates = RoleTemplates::all();
            $roles = Role::query()->whereNotNull('template_key')->get();

            foreach ($pending as $batch => $abilities) {
                $added = [];
                foreach ($roles as $role) {
                    $due = array_intersect($abilities, $templates[$role->template_key]['permissions'] ?? []);
                    $missing = array_diff($due, $role->permissions()->pluck('name')->all());
                    if ($missing !== []) {
                        $role->permissions()->attach($ids->only($missing)->values()->all());
                        $added[(string) $role->template_key] = array_values($missing);
                    }
                }

                RoleAbilityUpdate::query()->create(['batch' => $batch]);
                $this->audit->handle('roles.abilities_added', actor: AuditActor::system(), after: ['batch' => $batch, 'roles' => $added], tenantId: $school->id);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return count($pending);
        }));
    }
}
