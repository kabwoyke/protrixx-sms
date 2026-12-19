<?php

declare(strict_types=1);

use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Identity\Support\DeviceLabel;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Account\Devices;
use App\Livewire\Tenant\Account\Security;
use App\Livewire\Tenant\Auth\ForgotPassword;
use App\Livewire\Tenant\Auth\ResetPassword;
use App\Models\User;
use App\Models\UserSession;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function addSession(string $id, ?string $userId, string $agent = 'Mozilla/5.0 (Linux; Android 14) Chrome/120.0 Mobile Safari/537.36'): void
{
    UserSession::query()->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => '203.0.113.9', 'user_agent' => $agent, 'payload' => 'x', 'last_activity' => time() - 120]);
}

beforeEach(function (): void {
    FakeSmsGateway::reset();
    $this->school = Tenant::factory()->create(['slug' => 'acct-a']);
    $this->user = User::factory()->create(['email' => 'amina@example.test', 'phone' => '+254700000051', 'password' => 'correct-horse-9']);
    $this->colleague = User::factory()->create(['email' => 'peter@example.test', 'password' => 'correct-horse-9']);
    Tenancy::run($this->school->id, function (): void {
        SchoolMembership::factory()->create(['user_id' => $this->user->id]);
        SchoolMembership::factory()->create(['user_id' => $this->colleague->id]);
    });
    Tenancy::set($this->school->id);
    URL::defaults(['school' => 'acct-a']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('devices', function (): void {
    it('lists only my own devices, marks this one and keeps raw session ids off the page', function (): void {
        $this->actingAs($this->user);
        addSession(session()->getId(), $this->user->id, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) Safari/605.1');
        addSession('my-other-session-id', $this->user->id, 'Mozilla/5.0 (Windows NT 10.0) Firefox/121.0');
        addSession('colleague-session-id', $this->colleague->id, 'Mozilla/5.0 (Linux; Android 14) Chrome/120.0 Mobile Safari/537.36');

        $html = Livewire::test(Devices::class)
            ->assertSee('Firefox on Windows')
            ->assertSee('Safari on macOS')
            ->assertSee(__('ui.account.devices.current'))
            ->html();

        expect($html)->not->toContain('my-other-session-id')
            ->not->toContain('colleague-session-id')
            ->not->toContain('Chrome on Android');
    });

    it('cannot sign out the device it is running on', function (): void {
        $this->actingAs($this->user);
        $current = session()->getId();
        addSession($current, $this->user->id);

        Livewire::test(Devices::class)->call('revoke', DeviceLabel::handle($current));

        expect(UserSession::query()->whereKey($current)->exists())->toBeTrue();
    });

    it('signs out one of my other devices', function (): void {
        addSession('other-device', $this->user->id);
        $this->actingAs($this->user);

        Livewire::test(Devices::class)->call('revoke', DeviceLabel::handle('other-device'));

        expect(UserSession::query()->whereKey('other-device')->exists())->toBeFalse();
    });

    it('cannot sign out someone else\'s device, even knowing its handle', function (): void {
        addSession('colleague-device', $this->colleague->id);
        $this->actingAs($this->user);

        Livewire::test(Devices::class)->call('revoke', DeviceLabel::handle('colleague-device'));

        expect(UserSession::query()->whereKey('colleague-device')->exists())->toBeTrue();
    });

    it('ignores a made-up handle and the raw session id', function (): void {
        addSession('other-device', $this->user->id);
        $this->actingAs($this->user);

        Livewire::test(Devices::class)->call('revoke', 'other-device')->call('revoke', 'zzz');

        expect(UserSession::query()->whereKey('other-device')->exists())->toBeTrue();
    });

    it('signs out all other devices but keeps this one', function (): void {
        $this->actingAs($this->user);
        $current = session()->getId();
        addSession($current, $this->user->id);
        addSession('d1', $this->user->id);
        addSession('d2', $this->user->id);
        addSession('colleague-device', $this->colleague->id);

        Livewire::test(Devices::class)->call('revokeOthers');

        expect(UserSession::query()->where('user_id', $this->user->id)->pluck('id')->all())->toBe([$current])
            ->and(UserSession::query()->whereKey('colleague-device')->exists())->toBeTrue();
    });

    it('shows a friendly label per browser and system', function (string $agent, string $label): void {
        expect(DeviceLabel::from($agent))->toBe($label);
    })->with([
        ['Mozilla/5.0 (Linux; Android 14) Chrome/120.0 Mobile Safari/537.36', 'Chrome on Android'],
        ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1', 'Safari on iOS'],
        ['Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Edg/120.0', 'Edge on Windows'],
        ['', 'Unknown device'],
    ]);

    it('does not render for a guest', function (): void {
        $this->get('http://acct-a.localhost/account/devices')->assertRedirect('http://acct-a.localhost/login');
    });
});

describe('security: password', function (): void {
    it('changes the password, keeps this device and signs out the rest, including tokens', function (): void {
        $this->actingAs($this->user);
        $current = session()->getId();
        addSession($current, $this->user->id);
        addSession('other', $this->user->id);
        $this->user->createToken('phone');

        Livewire::test(Security::class)
            ->set('current_password', 'correct-horse-9')->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'a-brand-new-pass-7')
            ->call('changePassword')->assertHasNoErrors()->assertSet('passwordChanged', true);

        expect(Hash::check('a-brand-new-pass-7', $this->user->fresh()->password))->toBeTrue()
            ->and(UserSession::query()->pluck('id')->all())->toBe([$current])
            ->and(DB::table('personal_access_tokens')->count())->toBe(0);
    });

    it('needs the correct current password', function (): void {
        $this->actingAs($this->user);

        Livewire::test(Security::class)
            ->set('current_password', 'wrong')->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'a-brand-new-pass-7')
            ->call('changePassword')->assertHasErrors('current_password');

        expect(Hash::check('correct-horse-9', $this->user->fresh()->password))->toBeTrue();
    });

    it('enforces the password policy', function (string $weak): void {
        $this->actingAs($this->user);

        Livewire::test(Security::class)->set('current_password', 'correct-horse-9')->set('password', $weak)->set('password_confirmation', $weak)
            ->call('changePassword')->assertHasErrors('password');
    })->with(['short1', 'onlyletterslong', '1234567890123']);

    it('requires the confirmation to match and the password to be new', function (): void {
        $this->actingAs($this->user);

        Livewire::test(Security::class)->set('current_password', 'correct-horse-9')->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'different-pass-77')
            ->call('changePassword')->assertHasErrors('password');
        Livewire::test(Security::class)->set('current_password', 'correct-horse-9')->set('password', 'correct-horse-9')->set('password_confirmation', 'correct-horse-9')
            ->call('changePassword')->assertHasErrors('password');
    });
});

describe('security: two-step verification', function (): void {
    it('walks through set up, shows recovery codes once, then can be turned off', function (): void {
        $this->actingAs($this->user);
        $page = Livewire::test(Security::class)->call('startTwoFactor')->assertSee('<svg', false);
        $secret = $page->get('secret');

        $page->set('code', '000000')->call('confirmTwoFactor')->assertHasErrors('code');

        $page->set('code', (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30)))->call('confirmTwoFactor')
            ->assertHasNoErrors()->assertSet('secret', null);
        expect($page->get('recoveryCodes'))->toHaveCount(TwoFactor::RECOVERY_CODE_COUNT);
        $page->call('acknowledgeRecoveryCodes')->assertSet('recoveryCodes', []);

        expect(app(TwoFactor::class)->isEnabled($this->user))->toBeTrue();

        $this->travel(31)->seconds();
        $page->set('confirm_password', 'wrong')->set('code', (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30)))->call('disableTwoFactor')->assertHasErrors('confirm_password');
        expect(app(TwoFactor::class)->isEnabled($this->user))->toBeTrue();

        $page->set('confirm_password', 'correct-horse-9')->set('code', (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30)))->call('disableTwoFactor')->assertHasNoErrors();
        expect(app(TwoFactor::class)->isEnabled($this->user))->toBeFalse();
    });

    it('cannot be turned off with the password alone', function (): void {
        $setup = app(TwoFactor::class)->beginEnrolment($this->user);
        app(TwoFactor::class)->confirmEnrolment($this->user, (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->getTimestamp(), 30)));
        $this->actingAs($this->user);

        Livewire::test(Security::class)->set('confirm_password', 'correct-horse-9')->set('code', '000000')->call('disableTwoFactor')->assertHasErrors('code');

        expect(app(TwoFactor::class)->isEnabled($this->user))->toBeTrue();
    });

    it('does not let someone with it already on restart set-up', function (): void {
        $setup = app(TwoFactor::class)->beginEnrolment($this->user);
        app(TwoFactor::class)->confirmEnrolment($this->user, (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->getTimestamp(), 30)));
        $this->actingAs($this->user);

        Livewire::test(Security::class)->call('startTwoFactor')->assertForbidden();
    });

    it('refuses a secret set from the browser', function (): void {
        $this->actingAs($this->user);

        expect(fn () => Livewire::test(Security::class)->call('startTwoFactor')->set('secret', 'AAAAAAAAAAAAAAAA'))
            ->toThrow(CannotUpdateLockedPropertyException::class);
    });
});
describe('forgot password', function (): void {
    it('answers the same for a member and for a stranger', function (): void {
        Notification::fake();

        foreach (['amina@example.test', 'stranger@example.test'] as $email) {
            Livewire::test(ForgotPassword::class)->set('identifier', $email)->call('send')->assertSet('sent', 'email')->assertSee(__('ui.forgot.sent_email'));
        }

        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    });

    it('resets with an SMS code', function (): void {
        $page = Livewire::test(ForgotPassword::class)->set('identifier', '0700000051')->call('send')->assertSet('sent', 'phone');
        $code = FakeSmsGateway::lastCodeFor('+254700000051');

        $page->set('code', $code)->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'a-brand-new-pass-7')
            ->call('resetWithCode')->assertHasNoErrors()->assertRedirect(route('login'));

        expect(Hash::check('a-brand-new-pass-7', $this->user->fresh()->password))->toBeTrue();
    });

    it('rejects a wrong SMS code with a single message', function (): void {
        Livewire::test(ForgotPassword::class)->set('identifier', '0700000051')->call('send')
            ->set('code', '000000')->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'a-brand-new-pass-7')
            ->call('resetWithCode')->assertHasErrors('code')->assertSee(__('ui.forgot.invalid'));
    });

    it('resets with the emailed link, and the link is single-use', function (): void {
        $token = Password::broker()->createToken($this->user);

        Livewire::test(ResetPassword::class, ['token' => $token])->set('email', 'amina@example.test')
            ->set('password', 'a-brand-new-pass-7')->set('password_confirmation', 'a-brand-new-pass-7')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('login'));

        Livewire::test(ResetPassword::class, ['token' => $token])->set('email', 'amina@example.test')
            ->set('password', 'another-new-pass-8')->set('password_confirmation', 'another-new-pass-8')
            ->call('save')->assertHasErrors('email');
    });

    it('serves the reset page to guests and refuses a token changed in the browser', function (): void {
        $this->get('http://acct-a.localhost/reset-password/sometoken?email=amina@example.test')->assertOk();

        expect(fn () => Livewire::test(ResetPassword::class, ['token' => 'sometoken'])->set('token', 'other'))
            ->toThrow(CannotUpdateLockedPropertyException::class);
    });
});
