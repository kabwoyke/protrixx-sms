<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Models\Permission;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Access\RoleTemplates;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'rbac-a']);
    $this->b = Tenant::factory()->create(['slug' => 'rbac-b']);
    $this->provision = new ProvisionSchoolRoles;
    $this->provision->handle($this->a);
    $this->provision->handle($this->b);

    $this->teacher = User::factory()->create();
    $this->head = User::factory()->create();
    Tenancy::run($this->a->id, function (): void {
        SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
        SchoolMembership::factory()->create(['user_id' => $this->head->id]);
        $this->teacher->assignRole('Class Teacher');
        $this->head->assignRole('Principal');
    });
    Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->teacher->id]));

    $this->can = fn (string $schoolId, User $user, string $ability): bool => Tenancy::run($schoolId, fn () => $user->fresh()->can($ability));
});

afterEach(fn () => Tenancy::clear());

describe('provisioning', function (): void {
    it('gives every school the built-in roles with their abilities', function (): void {
        foreach ([$this->a, $this->b] as $school) {
            $names = Tenancy::run($school->id, fn () => Role::query()->pluck('name')->sort()->values()->all());

            expect($names)->toEqual(collect(RoleTemplates::all())->pluck('name')->sort()->values()->all());
        }

        $principal = Tenancy::run($this->a->id, fn () => Role::query()->where('template_key', 'principal')->first()->permissions->pluck('name')->sort()->values()->all());
        expect($principal)->toEqual(collect(P::all())->sort()->values()->all());
    });

    it('can be repeated without duplicating, and keeps what a school changed', function (): void {
        Tenancy::run($this->a->id, function (): void {
            $role = Role::query()->where('template_key', 'bursar')->firstOrFail();
            $role->update(['name' => 'Finance Officer']);
            $role->syncPermissions([P::DASHBOARD_FINANCE, P::AUDIT_VIEW]);
        });

        $this->provision->handle($this->a);

        Tenancy::run($this->a->id, function (): void {
            expect(Role::query()->count())->toBe(count(RoleTemplates::all()))
                ->and(Role::query()->where('template_key', 'bursar')->sole()->name)->toBe('Finance Officer')
                ->and(Role::query()->where('template_key', 'bursar')->sole()->permissions->pluck('name')->sort()->values()->all())->toBe([P::AUDIT_VIEW, P::DASHBOARD_FINANCE]);
        });
    });

    it('keeps the catalogue to well-formed resource:action names, each used by some template', function (): void {
        $used = collect(RoleTemplates::all())->pluck('permissions')->flatten()->unique()->all();

        foreach (P::all() as $name) {
            expect($name)->toMatch('/^[a-z-]+:[a-z-]+$/')->and($used)->toContain($name);
        }
        expect(Permission::query()->count())->toBe(count(P::all()));
    });
});

describe('roles belong to one school', function (): void {
    it('keeps each school\'s roles invisible to the other', function (): void {
        $roleOfA = Tenancy::run($this->a->id, fn () => Role::query()->where('template_key', 'principal')->firstOrFail());

        expect(Tenancy::run($this->b->id, fn () => Role::query()->find($roleOfA->id)))->toBeNull()
            ->and(Tenancy::run($this->b->id, fn () => Role::query()->pluck('id')->contains($roleOfA->id)))->toBeFalse();
    });

    it('lets two schools use the same role name', function (): void {
        $rows = collect([$this->a, $this->b])->map(fn ($school) => Tenancy::run($school->id, fn () => Role::query()->where('name', 'Bursar')->count()));

        expect($rows->all())->toBe([1, 1]);
    });

    it('refuses to assign a role of another school', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => Role::query()->where('template_key', 'principal')->firstOrFail());

        expect(fn () => Tenancy::run($this->a->id, fn () => $this->teacher->assignRole($foreign)))->toThrow(QueryException::class, 'foreign key constraint');
        expect(($this->can)($this->a->id, $this->teacher, P::ROLES_MANAGE))->toBeFalse();
    });
});

describe('a role grants abilities only in its own school', function (): void {
    it('lets a class teacher open the teaching dashboard and nothing more', function (): void {
        expect(($this->can)($this->a->id, $this->teacher, P::DASHBOARD_TEACHING))->toBeTrue()
            ->and(($this->can)($this->a->id, $this->teacher, P::ROLES_MANAGE))->toBeFalse()
            ->and(($this->can)($this->a->id, $this->teacher, P::AUDIT_VIEW))->toBeFalse();
    });

    it('gives the principal everything in their school', function (): void {
        foreach (P::all() as $ability) {
            expect(($this->can)($this->a->id, $this->head, $ability))->toBeTrue("principal lacks {$ability}");
        }
    });

    it('does not carry a role into a school where the person has none', function (): void {
        expect(($this->can)($this->b->id, $this->teacher, P::DASHBOARD_TEACHING))->toBeFalse();
    });

    it('does not carry a principal role into another school the person also belongs to', function (): void {
        Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->head->id]));

        expect(($this->can)($this->b->id, $this->head, P::ROLES_MANAGE))->toBeFalse()
            ->and(($this->can)($this->a->id, $this->head, P::ROLES_MANAGE))->toBeTrue();
    });

    it('answers correctly when the school changes within one process (no stale cache)', function (): void {
        $user = $this->teacher->fresh();

        $results = [
            Tenancy::run($this->a->id, fn () => $user->can(P::DASHBOARD_TEACHING)),
            Tenancy::run($this->b->id, fn () => $user->fresh()->can(P::DASHBOARD_TEACHING)),
            Tenancy::run($this->a->id, fn () => $user->fresh()->can(P::DASHBOARD_TEACHING)),
        ];

        expect($results)->toBe([true, false, true]);
    });

    it('applies a role change to the very next check', function (): void {
        $before = ($this->can)($this->a->id, $this->teacher, P::AUDIT_VIEW);
        Tenancy::run($this->a->id, fn () => Role::query()->where('template_key', 'class_teacher')->firstOrFail()->givePermissionTo(P::AUDIT_VIEW));
        $after = ($this->can)($this->a->id, $this->teacher, P::AUDIT_VIEW);

        expect([$before, $after])->toBe([false, true]);
    });

    it('fails closed when no school is set', function (): void {
        Tenancy::clear();

        expect(fn () => $this->teacher->fresh()->can(P::DASHBOARD_TEACHING))->toThrow(NoTenantContext::class);
    });

    it('does not know abilities that are not in the catalogue', function (): void {
        expect(($this->can)($this->a->id, $this->head, 'made:up'))->toBeFalse();
    });
});

describe('routes guarded by an ability', function (): void {
    beforeEach(function (): void {
        Route::middleware(['web', 'auth', 'permission:'.P::ROLES_MANAGE])->domain('{school}.localhost')->get('/_test/roles-only', fn () => 'ok');
        Route::middleware(['web', 'auth', 'can:'.P::AUDIT_VIEW])->domain('{school}.localhost')->get('/_test/audit-only', fn () => 'ok');
    });

    it('lets the holder through and turns others away with 403', function (): void {
        $this->actingAs($this->head)->get('http://rbac-a.localhost/_test/roles-only')->assertOk();
        $this->actingAs($this->teacher)->get('http://rbac-a.localhost/_test/roles-only')->assertForbidden();
        $this->actingAs($this->head)->get('http://rbac-a.localhost/_test/audit-only')->assertOk();
        $this->actingAs($this->teacher)->get('http://rbac-a.localhost/_test/audit-only')->assertForbidden();
    });

    it('turns a guest to the sign-in page', function (): void {
        $this->get('http://rbac-a.localhost/_test/roles-only')->assertRedirect('http://rbac-a.localhost/login');
    });

    it('does not honour an ability the person only holds at another school', function (): void {
        $this->actingAs($this->head)->get('http://rbac-b.localhost/_test/roles-only')->assertForbidden();
    });

    it('registers abilities with the gate', function (): void {
        Tenancy::set($this->a->id);

        expect(Gate::forUser($this->head)->allows(P::ROLES_MANAGE))->toBeTrue()
            ->and(Gate::forUser($this->teacher)->allows(P::ROLES_MANAGE))->toBeFalse();
    });
});
