<?php

declare(strict_types=1);

use App\Domain\Access\Actions\AssignMemberRoles;
use App\Domain\Access\Actions\DeleteRole;
use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Actions\SaveRole;
use App\Domain\Access\Actions\SetMembershipStatus;
use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Domain\Access\Exceptions\WouldLockOutSchool;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Members\Index as MembersIndex;
use App\Livewire\Tenant\Roles\Edit as RoleEdit;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create();
    $this->b = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    $this->head = User::factory()->create();
    $this->teacher = User::factory()->create();
    Tenancy::set($this->a->id);
    $this->headMembership = SchoolMembership::factory()->create(['user_id' => $this->head->id]);
    $this->teacherMembership = SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    $this->head->assignRole('Principal');
    $this->teacher->assignRole('Class Teacher');
    $this->actingAs($this->head);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('saving a role', function (): void {
    it('creates a custom role with only catalogue abilities, and audits it', function (): void {
        $role = app(SaveRole::class)->handle(null, '  Exams Officer ', [P::DASHBOARD_TEACHING, 'made:up', P::ACADEMIC_YEAR_MANAGE]);

        expect($role->name)->toBe('Exams Officer')
            ->and($role->template_key)->toBeNull()
            ->and($role->permissions->pluck('name')->sort()->values()->all())->toBe([P::ACADEMIC_YEAR_MANAGE, P::DASHBOARD_TEACHING]);

        $row = AuditLog::query()->where('action', 'role.created')->sole();
        expect($row->entity_id)->toBe($role->id)->and($row->actor_id)->toBe($this->head->id);
    });

    it('changes a role and records before and after', function (): void {
        $bursar = Role::query()->where('template_key', 'bursar')->firstOrFail();

        app(SaveRole::class)->handle($bursar, 'Finance Officer', [P::DASHBOARD_FINANCE, P::AUDIT_VIEW]);

        $row = AuditLog::query()->where('action', 'role.updated')->sole();
        expect($row->before)->toBe(['name' => 'Bursar', 'permissions' => [P::CALENDAR_VIEW, P::DASHBOARD_FINANCE]])
            ->and($row->after)->toBe(['name' => 'Finance Officer', 'permissions' => [P::AUDIT_VIEW, P::DASHBOARD_FINANCE]]);
    });

    it('refuses a role name already used in this school, but not one used in another school', function (): void {
        expect(fn () => app(SaveRole::class)->handle(null, 'Bursar', []))->toThrow(QueryException::class);

        $other = Tenancy::run($this->b->id, fn () => app(SaveRole::class)->handle(null, 'Exams Officer', []));
        expect(app(SaveRole::class)->handle(null, 'Exams Officer', [])->id)->not->toBe($other->id);
    });

    it('will not let the last role manager lose the ability', function (): void {
        $principal = Role::query()->where('template_key', 'principal')->firstOrFail();

        expect(fn () => app(SaveRole::class)->handle($principal, 'Principal', [P::DASHBOARD_LEADERSHIP]))->toThrow(WouldLockOutSchool::class);

        expect($principal->fresh()->permissions->pluck('name')->all())->toContain(P::ROLES_MANAGE)
            ->and(AuditLog::query()->where('action', 'role.updated')->exists())->toBeFalse();
    });

    it('allows removing the ability once someone else holds it', function (): void {
        $deputy = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $deputy->id]);
        $custom = app(SaveRole::class)->handle(null, 'Co-admin', [P::ROLES_MANAGE]);
        $deputy->assignRole($custom);

        $principal = Role::query()->where('template_key', 'principal')->firstOrFail();
        app(SaveRole::class)->handle($principal, 'Principal', [P::DASHBOARD_LEADERSHIP]);

        expect($principal->fresh()->permissions->pluck('name')->all())->toBe([P::DASHBOARD_LEADERSHIP]);
    });

    it('does not count a suspended person as someone who can manage roles', function (): void {
        $deputy = User::factory()->create();
        $membership = SchoolMembership::factory()->create(['user_id' => $deputy->id, 'status' => 'suspended']);
        $deputy->assignRole(app(SaveRole::class)->handle(null, 'Co-admin', [P::ROLES_MANAGE]));
        $principal = Role::query()->where('template_key', 'principal')->firstOrFail();

        expect(fn () => app(SaveRole::class)->handle($principal, 'Principal', [P::DASHBOARD_LEADERSHIP]))->toThrow(WouldLockOutSchool::class)
            ->and($membership->status)->toBe('suspended');
    });
});

describe('deleting a role', function (): void {
    it('deletes an unused role and audits it', function (): void {
        $role = app(SaveRole::class)->handle(null, 'Temporary', [P::DASHBOARD_TEACHING]);

        app(DeleteRole::class)->handle($role);

        expect(Role::query()->whereKey($role->id)->exists())->toBeFalse()
            ->and(AuditLog::query()->where('action', 'role.deleted')->exists())->toBeTrue();
    });

    it('refuses to delete a role someone holds', function (): void {
        $teacherRole = Role::query()->where('template_key', 'class_teacher')->firstOrFail();

        expect(fn () => app(DeleteRole::class)->handle($teacherRole))->toThrow(ValidationException::class);
        expect(Role::query()->whereKey($teacherRole->id)->exists())->toBeTrue();
    });
});

describe('who holds which role', function (): void {
    it('replaces a member\'s roles and audits the change', function (): void {
        $registrar = Role::query()->where('template_key', 'registrar')->firstOrFail();

        app(AssignMemberRoles::class)->handle($this->teacherMembership, [$registrar->id]);

        expect($this->teacher->fresh()->roles->pluck('name')->all())->toBe(['Registrar']);
        $row = AuditLog::query()->where('action', 'member.roles_changed')->sole();
        expect($row->before)->toBe(['roles' => ['Class Teacher']])->and($row->after)->toBe(['roles' => ['Registrar']]);
    });

    it('ignores role ids from another school', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => Role::query()->where('template_key', 'principal')->firstOrFail());

        app(AssignMemberRoles::class)->handle($this->teacherMembership, [$foreign->id]);

        expect($this->teacher->fresh()->roles)->toHaveCount(0)->and($this->teacher->fresh()->can(P::ROLES_MANAGE))->toBeFalse();
    });

    it('will not strip the last role manager', function (): void {
        expect(fn () => app(AssignMemberRoles::class)->handle($this->headMembership, []))->toThrow(WouldLockOutSchool::class);

        expect($this->head->fresh()->can(P::ROLES_MANAGE))->toBeTrue();
    });

    it('suspends and reactivates access, but not the last role manager', function (): void {
        app(SetMembershipStatus::class)->handle($this->teacherMembership, 'suspended');
        expect($this->teacherMembership->fresh()->status)->toBe('suspended');
        app(SetMembershipStatus::class)->handle($this->teacherMembership, 'active');
        expect($this->teacherMembership->fresh()->status)->toBe('active');

        expect(fn () => app(SetMembershipStatus::class)->handle($this->headMembership, 'suspended'))->toThrow(WouldLockOutSchool::class);
        expect($this->headMembership->fresh()->status)->toBe('active');
    });
});

describe('privilege escalation', function (): void {
    beforeEach(function (): void {
        // A role manager who is not a Principal: may manage roles and members, and nothing else.
        $role = app(SaveRole::class)->handle(null, 'Roles officer', [P::ROLES_MANAGE, P::ROLES_VIEW, P::MEMBERS_MANAGE, P::MEMBERS_VIEW]);
        $this->officer = User::factory()->create();
        $this->officerMembership = SchoolMembership::factory()->create(['user_id' => $this->officer->id]);
        $this->officer->assignRole($role);
        $this->principalRole = Role::query()->where('template_key', 'principal')->firstOrFail();
    });

    it('lets a role manager hand out abilities they hold', function (): void {
        $role = app(SaveRole::class)->handle(null, 'Member checker', [P::MEMBERS_VIEW], $this->officer);

        expect($role->permissions->pluck('name')->all())->toBe([P::MEMBERS_VIEW]);
    });

    it('refuses to give a role an ability the person does not hold', function (): void {
        expect(fn () => app(SaveRole::class)->handle(null, 'Sneaky', [P::MEMBERS_VIEW, P::AUDIT_EXPORT, P::SETTINGS_MANAGE], $this->officer))
            ->toThrow(function (CannotGrantMoreThanYouHold $e): void {
                expect($e->abilities)->toBe([P::AUDIT_EXPORT, P::SETTINGS_MANAGE]);
            });

        expect(Role::query()->where('name', 'Sneaky')->exists())->toBeFalse();
    });

    it('refuses to widen their own role', function (): void {
        $own = Role::query()->where('name', 'Roles officer')->firstOrFail();

        expect(fn () => app(SaveRole::class)->handle($own, 'Roles officer', [...$own->permissions->pluck('name')->all(), P::SCHOOL_MANAGE], $this->officer))
            ->toThrow(CannotGrantMoreThanYouHold::class);

        expect($own->fresh()->permissions->pluck('name')->contains(P::SCHOOL_MANAGE))->toBeFalse();
    });

    it('does not block edits that only keep or remove abilities they lack', function (): void {
        $bursar = Role::query()->where('template_key', 'bursar')->firstOrFail();
        $kept = $bursar->permissions->pluck('name')->all();

        app(SaveRole::class)->handle($bursar, 'Finance Officer', $kept, $this->officer);
        app(SaveRole::class)->handle($bursar, 'Finance Officer', [], $this->officer);

        expect($bursar->fresh()->permissions)->toHaveCount(0);
    });

    it('refuses to give a member a role that carries abilities the person lacks, including themselves', function (): void {
        expect(fn () => app(AssignMemberRoles::class)->handle($this->officerMembership, [$this->principalRole->id], $this->officer))
            ->toThrow(CannotGrantMoreThanYouHold::class)
            ->and(fn () => app(AssignMemberRoles::class)->handle($this->teacherMembership, [$this->principalRole->id], $this->officer))
            ->toThrow(CannotGrantMoreThanYouHold::class);

        expect($this->officer->fresh()->hasRole('Principal'))->toBeFalse()->and($this->teacher->fresh()->hasRole('Principal'))->toBeFalse();
    });

    it('lets them keep roles a member already has, and assign roles within their own abilities', function (): void {
        $role = Role::query()->where('name', 'Roles officer')->firstOrFail();

        app(AssignMemberRoles::class)->handle($this->teacherMembership, [$role->id], $this->officer);

        expect($this->teacher->fresh()->hasRole('Roles officer'))->toBeTrue();
    });

    it('lets a Principal, who holds everything, give anything', function (): void {
        app(AssignMemberRoles::class)->handle($this->teacherMembership, [$this->principalRole->id], $this->head);

        expect($this->teacher->fresh()->hasRole('Principal'))->toBeTrue();
    });

    it('is also enforced on the screens, with a clear message', function (): void {
        Auth::forgetGuards();
        $this->actingAs($this->officer);
        URL::defaults(['school' => $this->a->slug]);
        $other = Role::query()->where('template_key', 'bursar')->firstOrFail();

        Livewire::test(RoleEdit::class, ['role' => $other->id])->set('permissions', [P::AUDIT_EXPORT])->call('save')->assertHasErrors(['permissions']);
        Livewire::test(MembersIndex::class)->call('edit', $this->teacherMembership->id)->set('roleIds', [$this->principalRole->id])->call('saveRoles')->assertSet('error', __('ui.roles.escalation'));

        expect($other->fresh()->permissions->pluck('name')->contains(P::AUDIT_EXPORT))->toBeFalse();
    });
});
