<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\RequestPasswordReset;
use App\Domain\Identity\Actions\ResetPassword;
use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Models\UserSession;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    FakeSmsGateway::reset();
    $this->school = Tenant::factory()->create();
    $this->other = Tenant::factory()->create();
    $this->member = User::factory()->create(['email' => 'bursar@example.test', 'phone' => '+254700000031', 'password' => 'old-password-1']);
    $this->outsider = User::factory()->create(['email' => 'outsider@example.test', 'phone' => '+254700000032']);
    Tenancy::run($this->school->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->member->id]));
    Tenancy::run($this->other->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->outsider->id]));

    $this->inSchool = fn (Closure $fn) => Tenancy::run($this->school->id, $fn);
});

afterEach(fn () => Tenancy::clear());

describe('by email', function (): void {
    it('emails a reset link to a member', function (): void {
        Notification::fake();

        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('Bursar@Example.test'));

        Notification::assertSentTo($this->member, ResetPasswordNotification::class);
    });

    it('puts the school\'s own address in the emailed link, even outside a web request', function (): void {
        Notification::fake();
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('bursar@example.test'));

        Notification::assertSentTo($this->member, ResetPasswordNotification::class, function (ResetPasswordNotification $n): bool {
            $url = ($this->inSchool)(fn () => call_user_func(ResetPasswordNotification::$createUrlCallback, $this->member, $n->token));
            $parts = parse_url($url);

            return $parts['host'] === $this->school->slug.'.localhost'
                && str_starts_with($parts['path'], '/reset-password/'.$n->token)
                && str_contains($parts['query'], 'email=bursar%40example.test');
        });
    });

    it('sends nothing to a non-member or an unknown address, and does not say so', function (string $typed): void {
        Notification::fake();

        expect(fn () => ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle($typed)))->not->toThrow(Throwable::class);

        Notification::assertNothingSent();
    })->with(['outsider@example.test', 'nobody@example.test', 'not an identifier', '']);

    it('resets with the emailed token and signs the person out everywhere', function (): void {
        Notification::fake();
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('bursar@example.test'));
        $token = null;
        Notification::assertSentTo($this->member, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        UserSession::query()->insert(['id' => 'sess-1', 'user_id' => $this->member->id, 'payload' => 'x', 'last_activity' => time()]);
        ($this->inSchool)(fn () => $this->member->createToken('phone'));

        $ok = ($this->inSchool)(fn () => app(ResetPassword::class)->withEmailToken('bursar@example.test', $token, 'brand-new-pass-9'));

        expect($ok)->toBeTrue()
            ->and(Hash::check('brand-new-pass-9', $this->member->fresh()->password))->toBeTrue()
            ->and(UserSession::query()->where('user_id', $this->member->id)->count())->toBe(0)
            ->and(DB::table('personal_access_tokens')->count())->toBe(0);
    });

    it('rejects a wrong token, and the token cannot be used twice', function (): void {
        Notification::fake();
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('bursar@example.test'));
        $token = null;
        Notification::assertSentTo($this->member, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        expect(($this->inSchool)(fn () => app(ResetPassword::class)->withEmailToken('bursar@example.test', 'wrong-token', 'brand-new-pass-9')))->toBeFalse()
            ->and(($this->inSchool)(fn () => app(ResetPassword::class)->withEmailToken('bursar@example.test', $token, 'brand-new-pass-9')))->toBeTrue()
            ->and(($this->inSchool)(fn () => app(ResetPassword::class)->withEmailToken('bursar@example.test', $token, 'another-pass-77')))->toBeFalse();
    });

    it('will not reset a person who is not a member of this school, even with a valid token', function (): void {
        $token = Password::broker()->createToken($this->outsider);

        expect(($this->inSchool)(fn () => app(ResetPassword::class)->withEmailToken('outsider@example.test', $token, 'brand-new-pass-9')))->toBeFalse();
    });
});

describe('by phone code', function (): void {
    it('texts a code to a member and resets with it', function (): void {
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('0700 000 031'));
        $code = FakeSmsGateway::lastCodeFor('+254700000031');

        expect($code)->not->toBeNull();

        $ok = ($this->inSchool)(fn () => app(ResetPassword::class)->withSmsCode('+254700000031', $code, 'brand-new-pass-9'));

        expect($ok)->toBeTrue()->and(Hash::check('brand-new-pass-9', $this->member->fresh()->password))->toBeTrue();
    });

    it('texts nothing to a non-member', function (): void {
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('0700000032'));

        expect(FakeSmsGateway::$sent)->toBe([]);
    });

    it('rejects a wrong code and keeps the old password', function (): void {
        ($this->inSchool)(fn () => app(RequestPasswordReset::class)->handle('0700000031'));

        expect(($this->inSchool)(fn () => app(ResetPassword::class)->withSmsCode('+254700000031', '000000', 'brand-new-pass-9')))->toBeFalse()
            ->and(Hash::check('old-password-1', $this->member->fresh()->password))->toBeTrue();
    });

    it('cannot use a code that was sent to someone else, even a valid one', function (): void {
        Tenancy::run($this->other->id, fn () => app(RequestPasswordReset::class)->handle('0700000032'));
        $outsidersCode = FakeSmsGateway::lastCodeFor('+254700000032');

        expect(($this->inSchool)(fn () => app(ResetPassword::class)->withSmsCode('+254700000031', (string) $outsidersCode, 'brand-new-pass-9')))->toBeFalse();
    });
});
