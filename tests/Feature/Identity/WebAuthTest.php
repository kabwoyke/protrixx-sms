<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\VerifyTwoFactorChallenge;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Auth\Login;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function otpAt(string $secret): string
{
    return (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30));
}

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'login-a', 'name' => 'Login School A']);
    $this->other = Tenant::factory()->create(['slug' => 'login-b']);
    $this->user = User::factory()->create(['email' => 'head@example.test', 'password' => 'correct-horse-9']);
    $this->membership = Tenancy::run($this->school->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->user->id]));
    $this->outsider = User::factory()->create(['email' => 'out@example.test', 'password' => 'correct-horse-9']);
    Tenancy::run($this->other->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->outsider->id]));

    // Livewire::test() runs in this process, so give it the school the middleware would have set.
    Tenancy::set($this->school->id);
    URL::defaults(['school' => 'login-a']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('pages and routing', function (): void {
    it('shows the sign-in page to guests, with the school name', function (): void {
        $this->get('http://login-a.localhost/login')->assertOk()->assertSee('Login School A');
    });

    it('sends a guest asking for the dashboard to that school\'s sign-in page', function (): void {
        $this->get('http://login-a.localhost/')->assertRedirect('http://login-a.localhost/login');
    });

    it('sends a guest asking for account pages to sign in', function (string $path): void {
        $this->get("http://login-a.localhost{$path}")->assertRedirect('http://login-a.localhost/login');
    })->with(['/account/devices', '/account/security']);

    it('lets a signed-in member see the dashboard and sends them away from the sign-in page', function (): void {
        $this->actingAs($this->user)->get('http://login-a.localhost/')->assertOk()->assertSee('Login School A');
        $this->actingAs($this->user)->get('http://login-a.localhost/login')->assertRedirect('http://login-a.localhost');
    });

    it('does not let a member of another school in, and ends their session', function (): void {
        $this->actingAs($this->outsider)->get('http://login-a.localhost/')->assertForbidden();

        $this->assertGuest();
    });

    it('stops a suspended membership on the very next request', function (): void {
        $this->actingAs($this->user)->get('http://login-a.localhost/')->assertOk();
        Tenancy::run($this->school->id, fn () => SchoolMembership::query()->whereKey($this->membership->id)->update(['status' => 'suspended']));

        $this->get('http://login-a.localhost/')->assertForbidden();
    });

    it('signs out with a POST and cannot be signed out by a GET', function (): void {
        $this->actingAs($this->user)->get('http://login-a.localhost/logout')->assertStatus(405);

        $this->post('http://login-a.localhost/logout')->assertRedirect('http://login-a.localhost/login');
        $this->assertGuest();
    });

    it('has no sign-in page on the central domain', function (): void {
        $this->get('http://localhost/login')->assertNotFound();
    });
});

describe('the sign-in form', function (): void {
    it('signs a member in and sends them home', function (): void {
        $before = session()->getId();

        Livewire::test(Login::class)
            ->set('identifier', 'head@example.test')
            ->set('password', 'correct-horse-9')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('tenant.home'));

        expect(auth()->id())->toBe($this->user->id)
            ->and(session()->getId())->not->toBe($before);
    });

    it('signs in with a phone number', function (): void {
        $phoneUser = User::factory()->phoneOnly('+254700000041')->create(['password' => 'correct-horse-9']);
        SchoolMembership::factory()->create(['user_id' => $phoneUser->id]);

        Livewire::test(Login::class)->set('identifier', '0700 000 041')->set('password', 'correct-horse-9')->call('submit')->assertRedirect(route('tenant.home'));

        expect(auth()->id())->toBe($phoneUser->id);
    });

    it('shows one message for a wrong password, an unknown account and a non-member, and clears the password', function (string $identifier, string $password): void {
        Livewire::test(Login::class)
            ->set('identifier', $identifier)
            ->set('password', $password)
            ->call('submit')
            ->assertHasErrors('identifier')
            ->assertSet('password', '')
            ->assertSee(__('ui.auth.failed'));

        $this->assertGuest();
    })->with([
        'wrong password' => ['head@example.test', 'nope-nope-1'],
        'unknown account' => ['ghost@example.test', 'correct-horse-9'],
        'non-member' => ['out@example.test', 'correct-horse-9'],
    ]);

    it('validates that both fields are filled', function (): void {
        Livewire::test(Login::class)->call('submit')->assertHasErrors(['identifier' => 'required', 'password' => 'required']);
    });

    it('locks out after repeated failures and says how long to wait', function (): void {
        $page = Livewire::test(Login::class)->set('identifier', 'head@example.test');

        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            $page->set('password', 'nope-nope-1')->call('submit');
        }

        $page->set('password', 'correct-horse-9')->call('submit')->assertHasErrors('identifier')->assertSee(__('ui.auth.locked', ['minutes' => 15]));
        $this->assertGuest();
    });

    it('redirects a signed-in visitor straight home', function (): void {
        $this->actingAs($this->user);

        Livewire::test(Login::class)->assertRedirect(route('tenant.home'));
    });
});

describe('two-step verification at sign-in', function (): void {
    beforeEach(function (): void {
        $service = app(TwoFactor::class);
        $setup = $service->beginEnrolment($this->user);
        $this->recovery = $service->confirmEnrolment($this->user, otpAt($setup['secret']));
        $this->secret = $setup['secret'];
        $this->travel(31)->seconds();
    });

    it('asks for a code after the password and does not sign in yet', function (): void {
        Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')
            ->assertSet('awaitingCode', true)->assertSet('password', '')->assertNoRedirect();

        $this->assertGuest();
    });

    it('signs in with a valid code', function (): void {
        Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')
            ->set('code', otpAt($this->secret))->call('verifyCode')->assertRedirect(route('tenant.home'));

        expect(auth()->id())->toBe($this->user->id);
    });

    it('signs in with a recovery code, once', function (): void {
        Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')
            ->set('code', $this->recovery[0])->call('verifyCode')->assertRedirect(route('tenant.home'));
        auth()->logout();

        Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')
            ->set('code', $this->recovery[0])->call('verifyCode')->assertHasErrors('code');
    });

    it('rejects a wrong code', function (): void {
        Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')
            ->set('code', '000000')->call('verifyCode')->assertHasErrors('code')->assertSet('awaitingCode', true);

        $this->assertGuest();
    });

    it('limits guessing the code', function (): void {
        $page = Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit');

        foreach (range(1, VerifyTwoFactorChallenge::MAX_ATTEMPTS) as $i) {
            $page->set('code', '000000')->call('verifyCode');
        }

        $page->set('code', otpAt($this->secret))->call('verifyCode')->assertSet('awaitingCode', false);
        $this->assertGuest();
    });

    it('lets the code step time out', function (): void {
        $page = Livewire::test(Login::class)->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit');
        $this->travel(6)->minutes();

        $page->set('code', otpAt($this->secret))->call('verifyCode')->assertHasErrors('identifier')->assertSet('awaitingCode', false);
        $this->assertGuest();
    });

    it('cannot skip the password step by calling verifyCode first', function (): void {
        Livewire::test(Login::class)->set('code', otpAt($this->secret))->call('verifyCode')->assertHasErrors('identifier');

        $this->assertGuest();
    });

    it('cannot be flipped open from the browser: awaitingCode alone grants nothing', function (): void {
        Livewire::test(Login::class)->set('awaitingCode', true)->set('code', otpAt($this->secret))->call('verifyCode');

        $this->assertGuest();
    });
});

describe('session fixation', function (): void {
    it('issues a new session id and a new CSRF token when someone signs in', function (): void {
        $component = Livewire::test(Login::class);
        $idBefore = session()->getId();
        $tokenBefore = csrf_token();

        $component->set('identifier', 'head@example.test')->set('password', 'correct-horse-9')->call('submit')->assertHasNoErrors();

        expect(session()->getId())->not->toBe($idBefore)->and(csrf_token())->not->toBe($tokenBefore);
    });
});
