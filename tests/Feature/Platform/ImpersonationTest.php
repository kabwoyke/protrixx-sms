<?php

declare(strict_types=1);

use App\Domain\Access\Actions\AssignMemberRoles;
use App\Domain\Access\Actions\DeleteRole;
use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Actions\SaveRole;
use App\Domain\Access\Actions\SetMembershipStatus;
use App\Domain\Access\Models\Role;
use App\Domain\Identity\Actions\ChangePassword;
use App\Domain\Identity\Actions\EndOtherSessions;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\Actions\ChangeSchoolStatus;
use App\Domain\Platform\Actions\ConsumeImpersonation;
use App\Domain\Platform\Actions\StartImpersonation;
use App\Domain\Platform\Models\Impersonation;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Livewire\Platform\Console\Show;
use App\Models\User;
use App\Support\Tenancy\CrossTenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function supportUrlPath(string $url): string
{
    return (string) parse_url($url, PHP_URL_PATH);
}

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'imp-a']);
    $this->b = Tenant::factory()->create(['slug' => 'imp-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    $this->admin = PlatformAdmin::factory()->create(['name' => 'Sam Support']);
    $this->admin->forceFill(['two_factor_secret' => 'ABC', 'two_factor_confirmed_at' => now()])->save();
    $this->principal = User::factory()->create(['name' => 'Pat Principal']);
    $this->teacher = User::factory()->create(['name' => 'Tom Teacher']);

    Tenancy::run($this->a->id, function (): void {
        SchoolMembership::factory()->create(['user_id' => $this->principal->id]);
        SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
        $this->principal->assignRole('Principal');
        $this->teacher->assignRole('Class Teacher');
    });
});

afterEach(function (): void {
    Tenancy::clear();
    Context::flush();
    Auth::guard('platform')->logout();
});

function startSupport(string $userId, string $reason = 'Ticket 4411: report card missing'): array
{
    $url = app(StartImpersonation::class)->handle(test()->admin, test()->a, $userId, $reason);
    $impersonation = Tenancy::run(test()->a->id, fn () => Impersonation::query()->latest('id')->firstOrFail());

    return [$url, $impersonation];
}

describe('starting', function (): void {
    it('needs a real reason', function (string $reason): void {
        expect(fn () => app(StartImpersonation::class)->handle($this->admin, $this->a, $this->teacher->id, $reason))->toThrow(ValidationException::class);
        expect(Tenancy::run($this->a->id, fn () => Impersonation::query()->count()))->toBe(0);
    })->with(['', 'help', '         ', str_repeat('x', 301)]);

    it('only works for an active member of that school', function (): void {
        $outsider = User::factory()->create();
        $suspended = User::factory()->create();
        Tenancy::run($this->a->id, fn () => SchoolMembership::factory()->create(['user_id' => $suspended->id, 'status' => 'suspended']));
        Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create(['user_id' => $outsider->id]));

        foreach ([$outsider->id, $suspended->id, 'no-such-user'] as $id) {
            expect(fn () => app(StartImpersonation::class)->handle($this->admin, $this->a, $id, 'A perfectly good reason'))->toThrow(ValidationException::class);
        }
    });

    it('is refused for a suspended school and a disabled admin', function (): void {
        $this->admin->forceFill(['disabled_at' => now()])->save();
        expect(fn () => app(StartImpersonation::class)->handle($this->admin->fresh(), $this->a, $this->teacher->id, 'A perfectly good reason'))->toThrow(ValidationException::class);

        $this->admin->forceFill(['disabled_at' => null])->save();
        $this->a->suspend();
        expect(fn () => app(StartImpersonation::class)->handle($this->admin, $this->a->fresh(), $this->teacher->id, 'A perfectly good reason'))->toThrow(ValidationException::class);
    });

    it('gives a link on the school\'s own host, stores only a hash, and audits who, whom and why', function (): void {
        [$url, $row] = startSupport($this->teacher->id);

        expect($url)->toContain('imp-a.localhost')->toContain('/impersonate/');
        $token = basename(supportUrlPath($url));
        expect($row->token_hash)->toBe(hash('sha256', $token))->and(json_encode($row->toArray()))->not->toContain($token)
            ->and($row->expires_at->isFuture())->toBeTrue();

        $audit = CrossTenant::auditLogs()->where('action', 'impersonation.started')->sole();
        expect($audit->actor_type)->toBe('platform_admin')->and($audit->actor_id)->toBe($this->admin->id)->and($audit->tenant_id)->toBe($this->a->id)
            ->and($audit->after['user_id'])->toBe($this->teacher->id)->and($audit->after['reason'])->toBe('Ticket 4411: report card missing')
            ->and(json_encode($audit->toArray()))->not->toContain($token);
    });

    it('can be started from the console screen, which redirects to the link', function (): void {
        $this->actingAs($this->admin, 'platform');

        Livewire::test(Show::class, ['tenant' => $this->a->id])->call('chooseUser', $this->teacher->id)->set('impersonateReason', 'x')->call('startImpersonation')->assertHasErrors('reason')
            ->set('impersonateReason', 'Ticket 4411: report card missing')->call('startImpersonation')->assertHasNoErrors()->assertRedirectContains('imp-a.localhost');
    });
});

describe('opening the support session', function (): void {
    it('signs in as the school user, once, and never leaves the token usable again', function (): void {
        [$url, $row] = startSupport($this->teacher->id);

        $this->get($url)->assertRedirect()->assertSessionHas(ConsumeImpersonation::SESSION_KEY, $row->id);
        $this->assertAuthenticatedAs($this->teacher);
        expect(Tenancy::run($this->a->id, fn () => $row->fresh()->consumed_at))->not->toBeNull();

        Auth::guard('web')->logout();
        $this->flushSession();
        $this->get($url)->assertNotFound();
        $this->assertGuest();
    });

    it('audits the opening under the school user AND the real admin', function (): void {
        [$url] = startSupport($this->teacher->id);

        $this->get($url);

        $opened = CrossTenant::auditLogs()->where('action', 'impersonation.opened')->sole();
        expect($opened->actor_type)->toBe('user')->and($opened->actor_id)->toBe($this->teacher->id)->and($opened->impersonator_id)->toBe($this->admin->id)->and($opened->tenant_id)->toBe($this->a->id);
    });

    it('rejects a late link, a wrong token and a link used on another school', function (): void {
        [$url] = startSupport($this->teacher->id);
        $token = basename(supportUrlPath($url));

        $this->get('http://imp-a.localhost/impersonate/'.str_repeat('a', 48))->assertNotFound();
        $this->get('http://imp-b.localhost/impersonate/'.$token)->assertNotFound();
        $this->assertGuest();

        $this->travel(3)->minutes();
        $this->get($url)->assertNotFound();
        $this->assertGuest();
    });

    it('refuses a link whose person has since been suspended', function (): void {
        [$url] = startSupport($this->teacher->id);
        Tenancy::run($this->a->id, fn () => SchoolMembership::query()->where('user_id', $this->teacher->id)->update(['status' => 'suspended']));

        $this->get($url)->assertNotFound();
        $this->assertGuest();
    });

    it('does not work on a suspended school, nor after the school is suspended', function (): void {
        [$url] = startSupport($this->teacher->id);
        app(ChangeSchoolStatus::class)->suspend($this->admin, $this->a, 'Unpaid subscription');

        $this->get($url)->assertForbidden();
        $this->assertGuest();
        expect(Tenancy::run($this->a->id, fn () => Impersonation::query()->whereNull('ended_at')->count()))->toBe(0);
    });

    it('replaces whoever was signed in on that host', function (): void {
        [$url] = startSupport($this->teacher->id);

        $this->actingAs($this->principal)->get($url);

        $this->assertAuthenticatedAs($this->teacher);
    });

    it('is rate limited', function (): void {
        foreach (range(1, 10) as $i) {
            $this->get('http://imp-a.localhost/impersonate/nope')->assertNotFound();
        }

        $this->get('http://imp-a.localhost/impersonate/nope')->assertStatus(429);
    });
});

describe('during the session', function (): void {
    beforeEach(function (): void {
        [$this->url, $this->row] = startSupport($this->principal->id);
        // As if the one-time link had been opened: the row is in use.
        Tenancy::run($this->a->id, fn () => $this->row->forceFill(['consumed_at' => now()])->save());
        $this->asSupport = fn () => $this->actingAs($this->principal)->withSession([ConsumeImpersonation::SESSION_KEY => $this->row->id]);
    });

    it('shows an undismissable banner naming both people, with the way out', function (): void {
        ($this->asSupport)()->get('http://imp-a.localhost/')->assertOk()
            ->assertSee(__('ui.impersonation.banner', ['admin' => 'Sam Support', 'user' => 'Pat Principal']), false)
            ->assertSee(__('ui.impersonation.exit'))
            ->assertSee('/impersonation/exit', false);

        $this->flushSession();
        $this->actingAs($this->teacher)->get('http://imp-a.localhost/')->assertOk()->assertDontSee(__('ui.impersonation.exit'));
    });

    it('puts the admin on every audit row made by the session', function (): void {
        ($this->asSupport)()->get('http://imp-a.localhost/audit/export')->assertOk();

        $row = CrossTenant::auditLogs()->where('action', 'audit.exported')->sole();
        expect($row->actor_id)->toBe($this->principal->id)->and($row->impersonator_id)->toBe($this->admin->id);
    });

    it('does not leak the admin into the next ordinary request', function (): void {
        ($this->asSupport)()->get('http://imp-a.localhost/');
        $this->actingAs($this->teacher)->get('http://imp-a.localhost/audit/export');

        expect(Context::get('impersonator_id'))->toBeNull();
    });

    it('lets a principal in even when the school demands two-step verification they do not have', function (): void {
        Tenancy::run($this->a->id, fn () => app(SetTenantSetting::class)->handle(SettingCatalogue::REQUIRE_TWO_FACTOR_FOR_ADMINS, true));

        ($this->asSupport)()->get('http://imp-a.localhost/')->assertOk();
    });

    it('cannot change a password, devices or two-step verification', function (): void {
        Context::add('impersonator_id', $this->admin->id);

        expect(fn () => app(ChangePassword::class)->handle($this->principal, 'brand-new-password-1'))->toThrow(HttpException::class)
            ->and(fn () => app(EndOtherSessions::class)->exceptCurrent($this->principal, 'x'))->toThrow(HttpException::class)
            ->and(fn () => app(EndOtherSessions::class)->one($this->principal, 'x'))->toThrow(HttpException::class)
            ->and(fn () => app(TwoFactor::class)->beginEnrolment($this->principal))->toThrow(HttpException::class)
            ->and(fn () => app(TwoFactor::class)->confirmEnrolment($this->principal, '123456'))->toThrow(HttpException::class)
            ->and(fn () => app(TwoFactor::class)->disable($this->principal))->toThrow(HttpException::class);

        Context::forget('impersonator_id');
        expect(Hash::check('brand-new-password-1', $this->principal->fresh()->password))->toBeFalse();
    });

    it('cannot manage roles or change who has access', function (): void {
        $membership = Tenancy::run($this->a->id, fn () => SchoolMembership::query()->where('user_id', $this->principal->id)->firstOrFail());
        $role = Tenancy::run($this->a->id, fn () => Role::query()->firstOrFail());
        Context::add('impersonator_id', $this->admin->id);

        Tenancy::run($this->a->id, function () use ($membership, $role): void {
            expect(fn () => app(SaveRole::class)->handle(null, 'Backdoor', ['members:view']))->toThrow(HttpException::class)
                ->and(fn () => app(DeleteRole::class)->handle($role))->toThrow(HttpException::class)
                ->and(fn () => app(AssignMemberRoles::class)->handle($membership, [$role->id]))->toThrow(HttpException::class)
                ->and(fn () => app(SetMembershipStatus::class)->handle($membership, 'suspended'))->toThrow(HttpException::class);
        });

        Context::forget('impersonator_id');
        Tenancy::run($this->a->id, fn () => expect(Role::query()->where('name', 'Backdoor')->exists())->toBeFalse());
    });

    it('can still do those things when not impersonating', function (): void {
        app(ChangePassword::class)->handle($this->principal, 'brand-new-password-1');

        expect(Hash::check('brand-new-password-1', $this->principal->fresh()->password))->toBeTrue();
    });

    it('ends by itself at the time limit, signs the person out and says so', function (): void {
        $this->travel(31)->minutes();

        ($this->asSupport)()->get('http://imp-a.localhost/')->assertRedirect(route('login'));

        expect(Tenancy::run($this->a->id, fn () => $this->row->fresh()->ended_by))->toBe('expiry')
            ->and(CrossTenant::auditLogs()->where('action', 'impersonation.ended')->sole()->after)->toBe(['ended_by' => 'expiry']);
        $this->assertGuest();
    });

    it('ends when the admin exits, and returns to the console', function (): void {
        ($this->asSupport)()->post('http://imp-a.localhost/impersonation/exit')->assertRedirectContains('/console');

        expect(Tenancy::run($this->a->id, fn () => $this->row->fresh()->ended_by))->toBe('exit');
        $ended = CrossTenant::auditLogs()->where('action', 'impersonation.ended')->sole();
        expect($ended->actor_type)->toBe('platform_admin')->and($ended->actor_id)->toBe($this->admin->id);
        $this->assertGuest();
    });

    it('ends when the person simply signs out', function (): void {
        ($this->asSupport)()->post('http://imp-a.localhost/logout')->assertRedirectContains('/console');

        expect(Tenancy::run($this->a->id, fn () => $this->row->fresh()->ended_by))->toBe('exit');
    });

    it('stops working the moment it has ended, even if the cookie is replayed', function (): void {
        ($this->asSupport)()->post('http://imp-a.localhost/impersonation/exit');

        ($this->asSupport)()->get('http://imp-a.localhost/')->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('stops if the session no longer belongs to the person it was opened for', function (): void {
        $this->actingAs($this->teacher)->withSession([ConsumeImpersonation::SESSION_KEY => $this->row->id])->get('http://imp-a.localhost/')->assertRedirect(route('login'));
    });

    it('is ended by suspending the school', function (): void {
        ($this->asSupport)()->get('http://imp-a.localhost/')->assertOk();
        $this->get($this->url);

        app(ChangeSchoolStatus::class)->suspend($this->admin, $this->a, 'Unpaid subscription');

        expect(Tenancy::run($this->a->id, fn () => Impersonation::query()->whereNull('ended_at')->count()))->toBe(0);
        ($this->asSupport)()->get('http://imp-a.localhost/')->assertForbidden();
    });

    it('cannot be exited by someone who is not in a support session', function (): void {
        $this->actingAs($this->teacher)->post('http://imp-a.localhost/impersonation/exit')->assertNotFound();
    });
});

describe('isolation', function (): void {
    it('keeps a school\'s impersonation records away from other schools', function (): void {
        startSupport($this->teacher->id);

        expect(Tenancy::run($this->a->id, fn () => Impersonation::query()->count()))->toBe(1)->and(Tenancy::run($this->b->id, fn () => Impersonation::query()->count()))->toBe(0);
    });

    it('cannot record a support session for a user of another school through the database', function (): void {
        expect(fn () => DB::table('impersonations')->insert(['id' => '01HZZZZZZZZZZZZZZZZZZZZZZZ', 'tenant_id' => 'nonexistent', 'platform_admin_id' => $this->admin->id, 'user_id' => $this->teacher->id, 'reason' => 'x', 'token_hash' => 'h', 'expires_at' => now()]))->toThrow(QueryException::class);
    });
});
