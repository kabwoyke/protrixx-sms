<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Domain\Access\Models\Role;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Staff\Actions\InviteStaff;
use App\Domain\Staff\Actions\SaveStaffProfile;
use App\Domain\Staff\Models\StaffContract;
use App\Domain\Staff\Models\StaffProfile;
use App\Domain\Staff\Models\StaffQualification;
use App\Domain\Staff\Notifications\StaffInvitation;
use App\Livewire\Tenant\Staff\Index;
use App\Livewire\Tenant\Staff\Invite;
use App\Livewire\Tenant\Staff\Show;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
    $this->a = Tenant::factory()->create(['slug' => 'staff-a', 'name' => 'Staff School Alpha']);
    $this->b = Tenant::factory()->create(['slug' => 'staff-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'staff-a']);
    $this->users = [];
    foreach (['Principal', 'HR Officer', 'Proprietor', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
    $this->actingAs($this->users['Principal']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

/** @param array<string, mixed> $overrides */
function staffInput(array $overrides = []): array
{
    return array_merge(['name' => 'Juma Odhiambo', 'email' => 'juma@example.test', 'phone' => '', 'employment_type' => 'tsc', 'tsc_no' => '123456', 'subjects' => 'Mathematics, Physics, Mathematics'], $overrides);
}

function roleId(string $name): string
{
    return (string) Role::query()->where('name', $name)->value('id');
}

function membershipOf(User $user): SchoolMembership
{
    return SchoolMembership::query()->where('user_id', $user->id)->sole();
}

describe('invitations', function (): void {
    it('creates the account, membership, role and record, and emails a set-password link', function (): void {
        $profile = app(InviteStaff::class)->handle(staffInput(), [roleId('Class Teacher')]);
        $user = User::query()->where('email', 'juma@example.test')->sole();

        expect($profile->subjects)->toBe(['Mathematics', 'Physics'])
            ->and($user->hasRole('Class Teacher'))->toBeTrue()
            ->and(membershipOf($user)->status)->toBe('active');
        Notification::assertSentTo($user, StaffInvitation::class, fn (StaffInvitation $n): bool => $n->newAccount && str_starts_with($n->url, 'http://staff-a.') && str_contains($n->url, '/reset-password/'));
    });

    it('assigns several roles at once', function (): void {
        app(InviteStaff::class)->handle(staffInput(), [roleId('Class Teacher'), roleId('Librarian')]);

        expect(User::query()->where('email', 'juma@example.test')->sole()->roles()->count())->toBe(2);
    });

    it('reuses an account from another school without changing it, and sends no password link', function (): void {
        $known = User::factory()->create(['name' => 'Original Name', 'email' => 'juma@example.test']);
        $password = $known->password;

        app(InviteStaff::class)->handle(staffInput(), []);

        expect($known->fresh()->only(['name', 'password']))->toBe(['name' => 'Original Name', 'password' => $password])
            ->and(User::query()->where('email', 'juma@example.test')->count())->toBe(1);
        Notification::assertSentTo($known, StaffInvitation::class, fn (StaffInvitation $n): bool => ! $n->newAccount && str_ends_with($n->url, '/login'));
    });

    it('adds a phone-only person without sending anything', function (): void {
        app(InviteStaff::class)->handle(staffInput(['email' => '', 'phone' => '0700000456', 'tsc_no' => '']), []);

        expect(User::query()->where('phone', '+254700000456')->exists())->toBeTrue();
        Notification::assertNothingSent();
    });

    it('refuses a member twice, no contact, or a repeated TSC number', function (): void {
        app(InviteStaff::class)->handle(staffInput(), []);

        expect(fn () => app(InviteStaff::class)->handle(staffInput(['tsc_no' => '999']), []))->toThrow(ValidationException::class)
            ->and(fn () => app(InviteStaff::class)->handle(staffInput(['email' => '', 'tsc_no' => '999']), []))->toThrow(ValidationException::class)
            ->and(fn () => app(InviteStaff::class)->handle(staffInput(['email' => 'other@example.test']), []))->toThrow(ValidationException::class);
    });

    it('cannot hand out more than the inviter holds, and leaves nothing behind', function (): void {
        $this->actingAs($this->users['HR Officer']);

        expect(fn () => app(InviteStaff::class)->handle(staffInput(), [roleId('Principal')]))->toThrow(CannotGrantMoreThanYouHold::class)
            ->and(User::query()->where('email', 'juma@example.test')->exists())->toBeFalse()
            ->and(StaffProfile::query()->count())->toBe(0);
        Notification::assertNothingSent();
    });

    it('needs both staff and member management', function (): void {
        $this->actingAs($this->users['Proprietor']);

        expect(fn () => app(InviteStaff::class)->handle(staffInput(), []))->toThrow(AuthorizationException::class);
        Livewire::test(Invite::class)->assertForbidden();
    });
});

describe('records', function (): void {
    it('lets the same TSC number exist in two schools', function (): void {
        app(InviteStaff::class)->handle(staffInput(), []);

        $other = Tenancy::run($this->b->id, fn () => StaffProfile::factory()->create(['tsc_no' => '123456']));

        expect($other->tsc_no)->toBe('123456');
    });

    it('is closed to people without staff abilities and read-only without manage', function (): void {
        $membership = membershipOf($this->users['Class Teacher']);

        $this->actingAs($this->users['Class Teacher']);
        expect(fn () => app(SaveStaffProfile::class)->handle($membership, ['employment_type' => 'bom']))->toThrow(AuthorizationException::class);
        Livewire::test(Index::class)->assertForbidden();
        Livewire::test(Show::class, ['membership' => $membership])->assertForbidden();

        $this->actingAs($this->users['Proprietor']);
        Livewire::test(Show::class, ['membership' => $membership])->assertOk()->assertDontSee('Date joined')
            ->call('addContract')->assertForbidden();
    });

    it('cannot reach another school\'s member or entries', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create());
        $foreignEntry = Tenancy::run($this->b->id, fn () => StaffQualification::factory()->create());
        $mine = membershipOf($this->users['Class Teacher']);
        app(SaveStaffProfile::class)->handle($mine, ['employment_type' => 'bom']);

        Livewire::test(Show::class, ['membership' => $mine])->call('removeQualification', $foreignEntry->id)->assertStatus(404);
        expect(SchoolMembership::query()->find($foreign->id))->toBeNull()
            ->and(Tenancy::run($this->b->id, fn () => StaffQualification::query()->count()))->toBe(1);
    });

    it('saves details, qualifications and contracts from the screen', function (): void {
        $membership = membershipOf($this->users['Class Teacher']);

        Livewire::test(Show::class, ['membership' => $membership])
            ->set('employment_type', 'private')->set('job_title', 'Teacher of English')->call('save')->assertHasNoErrors()
            ->set('q_title', 'Diploma in Education')->set('q_year', '2019')->call('addQualification')->assertHasNoErrors()->assertSee('Diploma in Education')
            ->set('c_starts', '2030-01-01')->set('c_ends', '2029-01-01')->call('addContract')->assertHasErrors('c_ends')
            ->set('c_ends', '')->call('addContract')->assertHasNoErrors()->assertSee('open-ended');

        expect(StaffContract::query()->count())->toBe(1);
        Livewire::test(Index::class)->assertSee('Teacher of English')->set('search', 'zzz')->assertSee('No staff match.');
    });
});
