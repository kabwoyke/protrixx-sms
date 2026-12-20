<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Models\Role;
use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Members\Index as MembersIndex;
use App\Livewire\Tenant\Roles\Edit as RolesEdit;
use App\Livewire\Tenant\Roles\Index as RolesIndex;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'screens-a']);
    $this->b = Tenant::factory()->create(['slug' => 'screens-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    $this->head = User::factory()->create(['name' => 'Grace Head']);
    $this->teacher = User::factory()->create(['name' => 'Tom Teacher']);
    $this->registrar = User::factory()->create(['name' => 'Rita Registrar']);
    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'screens-a']);
    $this->headM = SchoolMembership::factory()->create(['user_id' => $this->head->id]);
    $this->teacherM = SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    $this->registrarM = SchoolMembership::factory()->create(['user_id' => $this->registrar->id]);
    $this->head->assignRole('Principal');
    $this->teacher->assignRole('Class Teacher');
    $this->registrar->assignRole('Registrar');

    $this->foreignRole = Tenancy::run($this->b->id, fn () => Role::query()->where('template_key', 'principal')->firstOrFail());
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('route access', function (): void {
    it('lets the principal open every school-admin page', function (string $path): void {
        $this->actingAs($this->head)->get("http://screens-a.localhost{$path}")->assertOk();
    })->with(['/roles', '/roles/create', '/members', '/audit']);

    it('turns a class teacher away from every one of them', function (string $path): void {
        $this->actingAs($this->teacher)->get("http://screens-a.localhost{$path}")->assertForbidden();
    })->with(['/roles', '/roles/create', '/members', '/audit', '/audit/export']);

    it('lets a registrar see and manage staff access but not roles or the log', function (): void {
        $this->actingAs($this->registrar);

        $this->get('http://screens-a.localhost/members')->assertOk();
        $this->get('http://screens-a.localhost/roles')->assertForbidden();
        $this->get('http://screens-a.localhost/audit')->assertForbidden();
    });

    it('does not open another school\'s role for editing, even for its own principal', function (): void {
        $this->actingAs($this->head)->get("http://screens-a.localhost/roles/{$this->foreignRole->id}/edit")->assertNotFound();
    });

    it('sends guests to sign in', function (): void {
        $this->get('http://screens-a.localhost/roles')->assertRedirect('http://screens-a.localhost/login');
    });
});

describe('the role list', function (): void {
    it('shows this school\'s roles with member counts and no other school\'s', function (): void {
        $this->actingAs($this->head);

        Livewire::test(RolesIndex::class)->assertSee('Class Teacher')->assertSee('Bursar')->assertSee('1 member');
        expect(Livewire::test(RolesIndex::class)->viewData('roles')->pluck('id'))->not->toContain($this->foreignRole->id);
    });

    it('deletes an unused role and refuses one that is held', function (): void {
        $this->actingAs($this->head);
        $librarian = Role::query()->where('template_key', 'librarian')->firstOrFail();
        $teacherRole = Role::query()->where('template_key', 'class_teacher')->firstOrFail();

        Livewire::test(RolesIndex::class)->call('delete', $librarian->id)->assertSet('error', null)
            ->call('delete', $teacherRole->id)->assertSet('error', __('ui.roles.in_use'));

        expect(Role::query()->whereKey($librarian->id)->exists())->toBeFalse()
            ->and(Role::query()->whereKey($teacherRole->id)->exists())->toBeTrue();
    });

    it('cannot delete another school\'s role by id', function (): void {
        $this->actingAs($this->head);

        Livewire::test(RolesIndex::class)->call('delete', $this->foreignRole->id)->assertNotFound();
        expect(Tenancy::run($this->b->id, fn () => Role::query()->whereKey($this->foreignRole->id)->exists()))->toBeTrue();
    });

    it('does not let someone without the ability call delete', function (): void {
        $this->actingAs($this->teacher);
        $librarian = Role::query()->where('template_key', 'librarian')->firstOrFail();

        Livewire::test(RolesIndex::class)->assertForbidden();
        expect(Role::query()->whereKey($librarian->id)->exists())->toBeTrue();
    });
});

describe('the role editor', function (): void {
    it('creates a role from the ticked abilities', function (): void {
        $this->actingAs($this->head);

        Livewire::test(RolesEdit::class)->set('name', 'Exams Officer')->set('permissions', [P::DASHBOARD_TEACHING, P::ACADEMIC_YEAR_MANAGE])
            ->call('save')->assertHasNoErrors()->assertRedirect(route('roles.index'));

        expect(Role::query()->where('name', 'Exams Officer')->sole()->permissions->pluck('name')->sort()->values()->all())->toBe([P::ACADEMIC_YEAR_MANAGE, P::DASHBOARD_TEACHING]);
    });

    it('loads an existing role for editing and saves changes', function (): void {
        $this->actingAs($this->head);
        $bursar = Role::query()->where('template_key', 'bursar')->firstOrFail();

        Livewire::test(RolesEdit::class, ['role' => $bursar->id])->assertSet('name', 'Bursar')->assertSet('permissions', [P::CALENDAR_VIEW, P::DASHBOARD_FINANCE])
            ->set('permissions', [P::DASHBOARD_FINANCE, P::AUDIT_VIEW])->call('save')->assertHasNoErrors();

        expect($bursar->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe([P::AUDIT_VIEW, P::DASHBOARD_FINANCE]);
    });

    it('validates the name and rejects made-up abilities', function (): void {
        $this->actingAs($this->head);

        Livewire::test(RolesEdit::class)->set('name', '')->call('save')->assertHasErrors(['name' => 'required']);
        Livewire::test(RolesEdit::class)->set('name', 'Bursar')->call('save')->assertHasErrors(['name' => 'unique']);
        Livewire::test(RolesEdit::class)->set('name', 'Hacker')->set('permissions', ['root:everything'])->call('save')->assertHasErrors('permissions.0');

        expect(Role::query()->where('name', 'Hacker')->exists())->toBeFalse();
    });

    it('lets a name be reused by another school', function (): void {
        Tenancy::run($this->b->id, fn () => Role::query()->create(['name' => 'Exams Officer', 'guard_name' => 'web']));
        $this->actingAs($this->head);

        Livewire::test(RolesEdit::class)->set('name', 'Exams Officer')->call('save')->assertHasNoErrors();
    });

    it('explains and refuses a change that would lock the school out', function (): void {
        $this->actingAs($this->head);
        $principal = Role::query()->where('template_key', 'principal')->firstOrFail();

        Livewire::test(RolesEdit::class, ['role' => $principal->id])->set('permissions', [P::DASHBOARD_LEADERSHIP])->call('save')
            ->assertHasErrors('permissions')->assertSee(__('ui.roles.lockout'));
    });

    it('refuses the edit page to someone without the ability and for another school\'s role', function (): void {
        $this->actingAs($this->teacher);
        Livewire::test(RolesEdit::class)->assertForbidden();

        $this->actingAs($this->head);
        Livewire::test(RolesEdit::class, ['role' => $this->foreignRole->id])->assertNotFound();
    });

    it('does not let the role being edited be swapped from the browser', function (): void {
        $this->actingAs($this->head);
        $bursar = Role::query()->where('template_key', 'bursar')->firstOrFail();

        expect(fn () => Livewire::test(RolesEdit::class, ['role' => $bursar->id])->set('roleId', $this->foreignRole->id))->toThrow(CannotUpdateLockedPropertyException::class);
    });
});

describe('staff access', function (): void {
    it('lists members of this school only, with their roles', function (): void {
        $stranger = User::factory()->create(['name' => 'Other School Person']);
        Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create(['user_id' => $stranger->id]));
        $this->actingAs($this->head);

        Livewire::test(MembersIndex::class)->assertSee('Tom Teacher')->assertSee('Class Teacher')->assertSee('Rita Registrar')->assertDontSee('Other School Person');
    });

    it('changes a member\'s roles', function (): void {
        $this->actingAs($this->registrar);
        $librarian = Role::query()->where('template_key', 'librarian')->firstOrFail();

        Livewire::test(MembersIndex::class)->call('edit', $this->teacherM->id)->assertSet('roleIds', [Role::query()->where('template_key', 'class_teacher')->value('id')])
            ->set('roleIds', [$librarian->id])->call('saveRoles')->assertSet('editing', null);

        expect($this->teacher->fresh()->roles->pluck('name')->all())->toBe(['Librarian']);
    });

    it('ignores role ids of another school submitted by hand', function (): void {
        $this->actingAs($this->registrar);

        Livewire::test(MembersIndex::class)->call('edit', $this->teacherM->id)->set('roleIds', [$this->foreignRole->id])->call('saveRoles');

        expect($this->teacher->fresh()->roles)->toHaveCount(0);
    });

    it('cannot edit a member of another school by id', function (): void {
        $stranger = User::factory()->create();
        $strangerM = Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create(['user_id' => $stranger->id]));
        $this->actingAs($this->registrar);

        Livewire::test(MembersIndex::class)->call('edit', $strangerM->id)->assertNotFound();
    });

    it('suspends and reactivates, and a suspended person can no longer open the school', function (): void {
        $this->actingAs($this->registrar);

        Livewire::test(MembersIndex::class)->call('setStatus', $this->teacherM->id, 'suspended')->assertSee(__('ui.members.suspended'));
        $this->actingAs($this->teacher)->get('http://screens-a.localhost/')->assertForbidden();

        $this->actingAs($this->registrar);
        Livewire::test(MembersIndex::class)->call('setStatus', $this->teacherM->id, 'active');
        $this->actingAs($this->teacher)->get('http://screens-a.localhost/')->assertOk();
    });

    it('rejects an invented status', function (): void {
        $this->actingAs($this->registrar);

        Livewire::test(MembersIndex::class)->call('setStatus', $this->teacherM->id, 'deleted')->assertStatus(422);
    });

    it('stops a registrar locking the school out by suspending the only role manager', function (): void {
        $this->actingAs($this->registrar);

        Livewire::test(MembersIndex::class)->call('setStatus', $this->headM->id, 'suspended')->assertSee(__('ui.roles.lockout'));

        expect($this->headM->fresh()->status)->toBe('active');
    });

    it('does not let a class teacher use it at all', function (): void {
        $this->actingAs($this->teacher);

        Livewire::test(MembersIndex::class)->assertForbidden();
    });
});
