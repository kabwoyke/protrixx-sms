<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Models\Permission;
use App\Domain\Access\Models\Role;
use App\Domain\Access\Models\RoleAbilityUpdate;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Access\RoleUpdates;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Tenancy;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'roles-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
});

function abilitiesOf(string $templateKey): array
{
    return Role::query()->where('template_key', $templateKey)->sole()->permissions()->pluck('name')->all();
}

/** As a school set up before the batches existed. */
function makeOld(): void
{
    RoleAbilityUpdate::query()->delete();
    $new = Permission::query()->whereIn('name', array_merge(...array_values(RoleUpdates::all())))->pluck('id');
    Role::query()->get()->each(fn (Role $role) => $role->permissions()->detach($new->all()));
}

it('starts a new school up to date', function (): void {
    expect(RoleAbilityUpdate::query()->count())->toBe(count(RoleUpdates::all()));

    $this->artisan('roles:add-new-abilities')->expectsOutput('Schools updated: 0.')->assertSuccessful();
});

it('gives an older school the new abilities once, leaving later removals alone', function (): void {
    makeOld();
    $custom = Role::query()->create(['name' => 'Our own role', 'guard_name' => P::GUARD]);
    expect(abilitiesOf('director_of_studies'))->not->toContain(P::ASSESSMENTS_MANAGE);

    $this->artisan('roles:add-new-abilities')->expectsOutput('Schools updated: 1.')->assertSuccessful();

    expect(abilitiesOf('director_of_studies'))->toContain(P::ASSESSMENTS_MANAGE, P::REPORTS_MANAGE)
        ->and(abilitiesOf('director_of_studies'))->not->toContain(P::REPORTS_SIGN)
        ->and(abilitiesOf('bursar'))->not->toContain(P::ANALYTICS_VIEW)
        ->and($custom->permissions()->count())->toBe(0);

    $role = Role::query()->where('template_key', 'director_of_studies')->sole();
    $role->permissions()->detach(Permission::query()->where('name', P::REPORTS_MANAGE)->pluck('id')->all());
    $this->artisan('roles:add-new-abilities')->expectsOutput('Schools updated: 0.')->assertSuccessful();

    expect(abilitiesOf('director_of_studies'))->not->toContain(P::REPORTS_MANAGE);
});
