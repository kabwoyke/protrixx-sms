<?php

declare(strict_types=1);

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\Services\ConsoleSignIn;
use App\Domain\Platform\Services\PlatformTwoFactor;
use App\Domain\Settings\Features;
use App\Livewire\Platform\Console\Audit;
use App\Livewire\Platform\Console\Dashboard;
use App\Livewire\Platform\Console\Login;
use App\Livewire\Platform\Console\Show;
use App\Livewire\Platform\Console\TwoFactor;
use App\Models\User;
use App\Support\Tenancy\CrossTenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function consoleCode(PlatformAdmin $admin, int $stepOffset = 0): string
{
    return (new Google2FA)->oathTotp((string) $admin->two_factor_secret, intdiv(now()->getTimestamp(), 30) + $stepOffset);
}

function enrolledAdmin(array $attributes = []): PlatformAdmin
{
    $admin = PlatformAdmin::factory()->create($attributes);
    $admin->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(32), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [Hash::make('aaaaa-bbbbb')]])->save();

    return $admin->fresh();
}

function consoleAudit(string $action): Collection
{
    return CrossTenant::auditLogs()->where('action', $action)->get();
}

beforeEach(function (): void {
    RateLimiter::clear('x');
    $this->school = Tenant::factory()->create(['slug' => 'con-a']);
});

afterEach(function (): void {
    Tenancy::clear();
    Auth::guard('platform')->logout();
    Context::flush();
});

describe('who can reach the console', function (): void {
    it('shows the sign-in page on the central domain only', function (): void {
        $this->get('http://localhost/console/login')->assertOk()->assertSee(__('ui.console.login.title'));
        $this->get('http://con-a.localhost/console/login')->assertNotFound();
        $this->get('http://con-a.localhost/console')->assertNotFound();
    });

    it('sends guests to the console sign-in, never to a school one', function (string $path): void {
        $this->get("http://localhost{$path}")->assertRedirect('http://localhost/console/login');
    })->with(['/console', '/console/audit', '/console/schools/anything']);

    it('rejects a guest signing out and a school user trying the console guard', function (): void {
        $this->post('http://localhost/console/logout')->assertRedirect('http://localhost/console/login');

        $this->actingAs(User::factory()->create())->get('http://localhost/console')->assertRedirect('http://localhost/console/login');
    });

    it('opens for an enrolled admin', function (): void {
        $this->actingAs(enrolledAdmin(), 'platform')->get('http://localhost/console')->assertOk()->assertSee(__('ui.console.dashboard.title'));
    });

    it('refuses an admin who has no two-step verification, even if somehow signed in', function (): void {
        $this->actingAs(PlatformAdmin::factory()->create(), 'platform')->get('http://localhost/console')->assertRedirect('http://localhost/console/login');
    });

    it('signs a disabled admin out at the next request', function (): void {
        $admin = enrolledAdmin(['disabled_at' => now()]);

        $this->actingAs($admin, 'platform')->get('http://localhost/console')->assertRedirect('http://localhost/console/login');
    });

    it('is closed to every component for anyone but an enrolled admin', function (): void {
        Livewire::test(Dashboard::class)->assertForbidden();
        Livewire::test(Audit::class)->assertForbidden();
        Livewire::test(Show::class, ['tenant' => $this->school->id])->assertForbidden();

        $this->actingAs(User::factory()->create());
        Livewire::test(Dashboard::class)->assertForbidden();
    });
});

describe('signing in', function (): void {
    it('does not say whether the email or the password was wrong, and records the failure without the email', function (): void {
        $admin = PlatformAdmin::factory()->create(['email' => 'real@protrixx.test']);

        Livewire::test(Login::class)->set('email', 'real@protrixx.test')->set('password', 'wrong')->call('submit')->assertHasErrors('email')->assertSee(__('ui.auth.failed'));
        Livewire::test(Login::class)->set('email', 'nobody@protrixx.test')->set('password', 'wrong')->call('submit')->assertHasErrors('email')->assertSee(__('ui.auth.failed'));

        $rows = consoleAudit('platform.login_failed');
        expect($rows)->toHaveCount(2)->and(json_encode($rows->toArray()))->not->toContain('real@protrixx.test')->not->toContain('nobody@');
        expect(Auth::guard('platform')->check())->toBeFalse();
    });

    it('turns away a disabled admin with the right password, with the same message', function (): void {
        PlatformAdmin::factory()->create(['email' => 'off@protrixx.test', 'password' => 'right-password-1', 'disabled_at' => now()]);

        Livewire::test(Login::class)->set('email', 'off@protrixx.test')->set('password', 'right-password-1')->call('submit')->assertSee(__('ui.auth.failed'));
    });

    it('locks out after repeated failures, even for the right password', function (): void {
        PlatformAdmin::factory()->create(['email' => 'lock@protrixx.test', 'password' => 'right-password-1']);

        foreach (range(1, 5) as $i) {
            Livewire::test(Login::class)->set('email', 'lock@protrixx.test')->set('password', 'wrong')->call('submit');
        }

        Livewire::test(Login::class)->set('email', 'lock@protrixx.test')->set('password', 'right-password-1')->call('submit')->assertHasErrors('email');
        expect(session()->has(ConsoleSignIn::PENDING_KEY))->toBeFalse()->and(consoleAudit('auth.locked_out'))->not->toBeEmpty();
    });

    it('treats a correct password as only the first step', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);

        Livewire::test(Login::class)->set('email', strtoupper($admin->email))->set('password', 'right-password-1')->call('submit')->assertRedirect(route('console.two-factor'));

        expect(Auth::guard('platform')->check())->toBeFalse()->and(session(ConsoleSignIn::PENDING_KEY))->toBe($admin->id);
    });

    it('completes with a current authenticator code and records it', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        Livewire::test(TwoFactor::class)->set('code', consoleCode($admin))->call('verify')->assertRedirect(route('console.dashboard'));

        expect(Auth::guard('platform')->id())->toBe($admin->id)
            ->and(consoleAudit('platform.login'))->toHaveCount(1)
            ->and(consoleAudit('platform.login')->first()->actor_id)->toBe($admin->id)
            ->and($admin->fresh()->last_login_at)->not->toBeNull();
    });

    it('rejects a wrong code and a replayed one', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        Livewire::test(TwoFactor::class)->set('code', '000000')->call('verify')->assertHasErrors('code');
        expect(Auth::guard('platform')->check())->toBeFalse()->and(consoleAudit('platform.two_factor_failed'))->toHaveCount(1);

        $code = consoleCode($admin);
        Livewire::test(TwoFactor::class)->set('code', $code)->call('verify')->assertHasNoErrors();
        Auth::guard('platform')->logout();

        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');
        Livewire::test(TwoFactor::class)->set('code', $code)->call('verify')->assertHasErrors('code');
        expect(Auth::guard('platform')->check())->toBeFalse();
    });

    it('accepts a recovery code once only', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        Livewire::test(TwoFactor::class)->set('code', 'aaaaa-bbbbb')->call('verify')->assertHasNoErrors();
        expect(Auth::guard('platform')->check())->toBeTrue()->and(consoleAudit('platform.recovery_code_used'))->toHaveCount(1)->and($admin->fresh()->two_factor_recovery_codes)->toBe([]);

        Auth::guard('platform')->logout();
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');
        Livewire::test(TwoFactor::class)->set('code', 'aaaaa-bbbbb')->call('verify')->assertHasErrors('code');
    });

    it('locks the second step after repeated wrong codes', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        foreach (range(1, 5) as $i) {
            Livewire::test(TwoFactor::class)->set('code', '000000')->call('verify');
        }

        Livewire::test(TwoFactor::class)->set('code', consoleCode($admin))->call('verify')->assertHasErrors('code');
        expect(Auth::guard('platform')->check())->toBeFalse();
    });

    it('forgets a password-verified session after ten minutes', function (): void {
        $admin = enrolledAdmin(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        $this->travel(11)->minutes();

        Livewire::test(TwoFactor::class)->assertRedirect(route('console.login'));
    });

    it('does not open the second step to someone who skipped the first', function (): void {
        Livewire::test(TwoFactor::class)->assertRedirect(route('console.login'));

        // Even if the page were reached, a code alone signs nobody in.
        expect(app(ConsoleSignIn::class)->pendingAdmin())->toBeNull();
    });

    it('makes an admin without two-step verification enrol before getting in, and shows recovery codes once', function (): void {
        $admin = PlatformAdmin::factory()->create(['password' => 'right-password-1']);
        Livewire::test(Login::class)->set('email', $admin->email)->set('password', 'right-password-1')->call('submit');

        $page = Livewire::test(TwoFactor::class)->assertSee(__('ui.console.two_factor.setup_title'))->assertSeeHtml('<svg');
        $admin->refresh();
        expect($admin->two_factor_secret)->not->toBeNull()->and($admin->hasTwoFactor())->toBeFalse()
            ->and(DB::table('platform_admins')->where('id', $admin->id)->value('two_factor_secret'))->not->toContain($admin->two_factor_secret);

        $page->set('code', '000000')->call('verify')->assertHasErrors('code');
        expect(Auth::guard('platform')->check())->toBeFalse();

        $page->set('code', consoleCode($admin))->call('verify')->assertHasNoErrors()->assertSee(__('ui.console.two_factor.saved_title'));
        expect($page->get('recoveryCodes'))->toHaveCount(8)->and(Auth::guard('platform')->check())->toBeTrue()->and($admin->fresh()->hasTwoFactor())->toBeTrue()
            ->and(consoleAudit('platform.two_factor_enabled'))->toHaveCount(1);

        $page->call('continue')->assertRedirect(route('console.dashboard'));
    });

    it('never lets a confirmed second factor be replaced through the enrolment path', function (): void {
        $admin = enrolledAdmin();
        $secret = $admin->two_factor_secret;

        expect(app(PlatformTwoFactor::class)->begin($admin))->toBeNull();
        expect($admin->fresh()->two_factor_secret)->toBe($secret);
    });

    it('signs out and records it', function (): void {
        $admin = enrolledAdmin();

        $this->actingAs($admin, 'platform')->post('http://localhost/console/logout')->assertRedirect('http://localhost/console/login');

        expect(Auth::guard('platform')->check())->toBeFalse()->and(consoleAudit('platform.logout'))->toHaveCount(1);
    });
});

describe('managing schools', function (): void {
    beforeEach(function (): void {
        $this->admin = enrolledAdmin();
        $this->actingAs($this->admin, 'platform');
    });

    it('lists and searches schools', function (): void {
        Tenant::factory()->create(['name' => 'Zebra Demo Academy 999', 'slug' => 'zebra-999']);

        Livewire::test(Dashboard::class)->assertSee('Zebra Demo Academy 999')->set('search', 'zebra')->assertSee('Zebra Demo Academy 999')->assertDontSee($this->school->name)
            ->set('search', '%')->assertDontSee('Zebra Demo Academy 999');
    });

    it('creates a school with its roles, a Principal and a one-time setup link', function (): void {
        $page = Livewire::test(Dashboard::class)->set('name', 'Baraka Demo School')->set('slug', 'Baraka-Demo')->set('principal_name', 'Grace Wanjiku')->set('principal_email', 'Grace@Example.test')->call('create')->assertHasNoErrors();

        $school = Tenant::query()->where('slug', 'baraka-demo')->firstOrFail();
        $user = User::query()->where('email', 'grace@example.test')->firstOrFail();
        expect(Tenancy::run($school->id, fn () => SchoolMembership::query()->where('user_id', $user->id)->exists()))->toBeTrue()
            ->and(Tenancy::run($school->id, fn () => $user->fresh()->hasRole('Principal')))->toBeTrue();

        $url = $page->get('setupUrl');
        expect($url)->toStartWith('http://baraka-demo.localhost')->toContain('/reset-password/')->toContain('email=grace%40example.test');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url($url, PHP_URL_PATH));
        expect(Password::broker()->tokenExists($user, $token))->toBeTrue();

        $audit = consoleAudit('tenant.created');
        expect($audit)->toHaveCount(1)->and($audit->first()->actor_type)->toBe('platform_admin')->and($audit->first()->actor_id)->toBe($this->admin->id)->and($audit->first()->tenant_id)->toBe($school->id)
            ->and(json_encode(CrossTenant::auditLogs()->get()->toArray()))->not->toContain($token);

        $page->call('dismissSetupLink')->assertSet('setupUrl', null);
    });

    it('rejects bad names and addresses, and writes nothing', function (array $change): void {
        $before = Tenant::query()->count();
        $input = $change + ['name' => 'Good School', 'slug' => 'good-school', 'principal_name' => 'Grace', 'principal_email' => 'g@example.test'];

        Livewire::test(Dashboard::class)->set($input)->call('create')->assertHasErrors();

        expect(Tenant::query()->count())->toBe($before);
    })->with([
        'reserved address' => [['slug' => 'admin']],
        'duplicate address' => [['slug' => 'con-a']],
        'dots in address' => [['slug' => 'a.b']],
        'address with spaces' => [['slug' => 'my school']],
        'short name' => [['name' => 'ab']],
        'bad email' => [['principal_email' => 'nope']],
        'empty principal' => [['principal_name' => '']],
    ]);

    it('gives an existing person a membership without touching their password', function (): void {
        $existing = User::factory()->create(['email' => 'both@example.test']);
        $hash = $existing->password;

        Livewire::test(Dashboard::class)->set(['name' => 'Second School', 'slug' => 'second-school', 'principal_name' => 'X Y', 'principal_email' => 'both@example.test'])->call('create');

        expect($existing->fresh()->password)->toBe($hash)->and(User::query()->where('email', 'both@example.test')->count())->toBe(1);
    });

    it('suspends only with a reason, stops the school at once, and reactivates', function (): void {
        $page = Livewire::test(Show::class, ['tenant' => $this->school->id]);

        $page->set('suspendReason', 'no')->call('suspend')->assertHasErrors('reason');
        expect($this->school->fresh()->isActive())->toBeTrue();

        $page->set('suspendReason', 'Unpaid subscription, ticket 4411')->call('suspend')->assertHasNoErrors();
        expect($this->school->fresh()->isActive())->toBeFalse();
        $this->get('http://con-a.localhost/login')->assertForbidden();
        expect(consoleAudit('tenant.suspended')->first()->after)->toBe(['reason' => 'Unpaid subscription, ticket 4411']);

        $this->actingAs($this->admin, 'platform');
        Livewire::test(Show::class, ['tenant' => $this->school->id])->call('reactivate');
        expect($this->school->fresh()->isActive())->toBeTrue();
        Auth::shouldUse('web');
        $this->get('http://con-a.localhost/login')->assertOk();
        expect(consoleAudit('tenant.reactivated'))->toHaveCount(1);
    });

    it('switches features for one school only, audited with the admin', function (): void {
        $other = Tenant::factory()->create(['slug' => 'con-b']);

        Livewire::test(Show::class, ['tenant' => $this->school->id])->call('setFeature', Features::PARENT_PORTAL, true)->assertSee(__('ui.console.school.feature_on'));

        expect(Tenancy::run($this->school->id, fn () => Features::enabled(Features::PARENT_PORTAL)))->toBeTrue()
            ->and(Tenancy::run($other->id, fn () => Features::enabled(Features::PARENT_PORTAL)))->toBeFalse();
        $row = consoleAudit('feature.changed')->first();
        expect($row->actor_type)->toBe('platform_admin')->and($row->actor_id)->toBe($this->admin->id)->and($row->tenant_id)->toBe($this->school->id);

        Livewire::test(Show::class, ['tenant' => $this->school->id])->call('setFeature', 'made_up', true)->assertStatus(422);
    });

    it('cannot be pointed at a different school by editing the page', function (): void {
        $other = Tenant::factory()->create(['slug' => 'con-b']);
        $page = Livewire::test(Show::class, ['tenant' => $this->school->id]);

        expect(fn () => $page->set('tenantId', $other->id))->toThrow(Exception::class, 'Cannot update locked property');
        Livewire::test(Show::class, ['tenant' => 'does-not-exist'])->assertNotFound();
    });

    it('lists a school\'s staff and nothing of any other school', function (): void {
        $other = Tenant::factory()->create(['slug' => 'con-b']);
        $mine = User::factory()->create(['name' => 'Alice Mine']);
        $theirs = User::factory()->create(['name' => 'Bob Theirs']);
        Tenancy::run($this->school->id, fn () => SchoolMembership::factory()->create(['user_id' => $mine->id]));
        Tenancy::run($other->id, fn () => SchoolMembership::factory()->create(['user_id' => $theirs->id]));

        Livewire::test(Show::class, ['tenant' => $this->school->id])->assertSee('Alice Mine')->assertDontSee('Bob Theirs');
    });
});

describe('the cross-school activity log', function (): void {
    beforeEach(function (): void {
        $this->admin = enrolledAdmin();
        $this->actingAs($this->admin, 'platform');
        $this->other = Tenant::factory()->create(['slug' => 'con-b']);
        Tenancy::run($this->school->id, fn () => app(RecordAudit::class)->handle('alpha.in.a'));
        Tenancy::run($this->other->id, fn () => app(RecordAudit::class)->handle('beta.in.b'));
        app(RecordAudit::class)->handle('gamma.platform', actor: AuditActor::platformAdmin($this->admin->id), tenantId: null);
    });

    it('shows every school and the platform, and filters by each', function (): void {
        Livewire::test(Audit::class)->assertSee('alpha.in.a')->assertSee('beta.in.b')->assertSee('gamma.platform')
            ->set('school', $this->school->id)->assertSee('alpha.in.a')->assertDontSee('beta.in.b')->assertDontSee('gamma.platform')
            ->set('school', 'platform')->assertSee('gamma.platform')->assertDontSee('alpha.in.a')
            ->set('school', '')->set('action', 'beta.')->assertSee('beta.in.b')->assertDontSee('alpha.in.a');
    });

    it('names Protrixx staff and marks them', function (): void {
        Livewire::test(Audit::class)->assertSee($this->admin->name)->assertSee(__('ui.console.audit.protrixx'));
    });
});
