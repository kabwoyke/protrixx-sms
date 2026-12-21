<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Models\Permission;
use App\Domain\Access\Models\Role;
use App\Domain\Access\Models\RoleAbilityUpdate;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Access\RoleTemplates;
use App\Domain\Access\RoleUpdates;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gives a school the built-in roles. Safe to repeat: a role that already exists (possibly renamed
 * or trimmed by the school) is left exactly as it is; only missing ones are created.
 */
final class ProvisionSchoolRoles
{
    public function handle(Tenant $school): void
    {
        Tenancy::run($school->id, function (): void {
            PermissionCatalogue::sync();

            $abilityIds = Permission::query()->pluck('id', 'name');
            $existing = Role::query()->whereNotNull('template_key')->pluck('template_key')->all();
            $taken = Role::query()->pluck('name')->all();

            foreach (RoleTemplates::all() as $key => $template) {
                if (in_array($key, $existing, true)) {
                    continue;
                }

                $role = Role::query()->create([
                    'name' => in_array($template['name'], $taken, true) ? $template['name'].' (standard)' : $template['name'],
                    'guard_name' => PermissionCatalogue::GUARD,
                    'template_key' => $key,
                ]);

                $role->permissions()->attach($abilityIds->only($template['permissions'])->values()->all());
            }

            // A school given its roles just now starts up to date.
            if ($existing === []) {
                foreach (array_keys(RoleUpdates::all()) as $batch) {
                    RoleAbilityUpdate::query()->firstOrCreate(['batch' => $batch]);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
