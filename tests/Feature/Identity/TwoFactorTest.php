<?php

declare(strict_types=1);

use App\Domain\Identity\Models\UserTwoFactor;
use App\Domain\Identity\Services\TwoFactor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

/** The code an authenticator app would show right now, by the app clock (so travel() works). */
function otpNow(string $secret): string
{
    return (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30));
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->twoFactor = app(TwoFactor::class);
    $this->google = new Google2FA;

    $this->enrol = function (): array {
        $setup = $this->twoFactor->beginEnrolment($this->user);
        $codes = $this->twoFactor->confirmEnrolment($this->user, otpNow($setup['secret']));

        return [$setup['secret'], $codes];
    };
});

it('starts enrolment with a secret, an otpauth link and a QR image, not yet enabled', function (): void {
    $setup = $this->twoFactor->beginEnrolment($this->user);

    expect($setup['secret'])->toHaveLength(32)
        ->and($setup['uri'])->toStartWith('otpauth://totp/')
        ->and($setup['qr_svg'])->toContain('<svg')
        ->and($this->twoFactor->isEnabled($this->user))->toBeFalse();
});

it('encrypts the secret and the recovery codes at rest', function (): void {
    [$secret] = ($this->enrol)();
    $raw = DB::table('user_two_factors')->where('user_id', $this->user->id)->first();

    expect($raw->secret)->not->toContain($secret)
        ->and($raw->recovery_codes)->not->toContain('-');
});

it('confirms with a valid code and hands out recovery codes once', function (): void {
    [, $codes] = ($this->enrol)();

    expect($this->twoFactor->isEnabled($this->user))->toBeTrue()
        ->and($codes)->toHaveCount(TwoFactor::RECOVERY_CODE_COUNT)
        ->and($codes[0])->toMatch('/^[a-z0-9]{5}-[a-z0-9]{5}$/')
        ->and(UserTwoFactor::query()->find($this->user->id)->recovery_codes[0])->not->toBe($codes[0]);
});

it('does not confirm with a wrong code', function (): void {
    $this->twoFactor->beginEnrolment($this->user);

    expect($this->twoFactor->confirmEnrolment($this->user, '000000'))->toBeNull()
        ->and($this->twoFactor->isEnabled($this->user))->toBeFalse();
});

it('does not let an already-enabled user re-confirm and get fresh recovery codes', function (): void {
    [$secret] = ($this->enrol)();
    $this->travel(60)->seconds();

    expect($this->twoFactor->confirmEnrolment($this->user->fresh(), otpNow($secret)))->toBeNull();
});

it('accepts an authenticator code at sign-in, but only once', function (): void {
    [$secret] = ($this->enrol)();
    $this->travel(31)->seconds();
    $code = otpNow($secret);

    expect($this->twoFactor->verifyChallenge($this->user, $code))->toBeTrue()
        ->and($this->twoFactor->verifyChallenge($this->user, $code))->toBeFalse();
});

it('rejects the code used to confirm enrolment if replayed straight away', function (): void {
    [$secret] = ($this->enrol)();

    expect($this->twoFactor->verifyChallenge($this->user, otpNow($secret)))->toBeFalse();
});

it('rejects wrong and malformed codes', function (string $input): void {
    ($this->enrol)();

    expect($this->twoFactor->verifyChallenge($this->user, $input))->toBeFalse();
})->with(['000000', '12345', 'abcdef', '', 'aaaaa-bbbbb']);

it('accepts each recovery code once and no more', function (): void {
    [, $codes] = ($this->enrol)();

    expect($this->twoFactor->verifyChallenge($this->user, $codes[0]))->toBeTrue()
        ->and($this->twoFactor->verifyChallenge($this->user, $codes[0]))->toBeFalse()
        ->and($this->twoFactor->verifyChallenge($this->user, strtoupper($codes[1])))->toBeTrue()
        ->and(UserTwoFactor::query()->find($this->user->id)->recovery_codes)->toHaveCount(TwoFactor::RECOVERY_CODE_COUNT - 2);
});

it('refuses a challenge when two-factor is not enabled or only half set up', function (): void {
    expect($this->twoFactor->verifyChallenge($this->user, '123456'))->toBeFalse();

    $setup = $this->twoFactor->beginEnrolment($this->user);

    expect($this->twoFactor->verifyChallenge($this->user, otpNow($setup['secret'])))->toBeFalse();
});

it('can be disabled', function (): void {
    ($this->enrol)();
    $this->twoFactor->disable($this->user);

    expect($this->twoFactor->isEnabled($this->user))->toBeFalse();
});

it('restarting enrolment throws away the old secret and codes', function (): void {
    [$oldSecret] = ($this->enrol)();
    $this->twoFactor->beginEnrolment($this->user);

    expect($this->twoFactor->isEnabled($this->user))->toBeFalse();
    $this->travel(31)->seconds();
    expect($this->twoFactor->verifyChallenge($this->user, otpNow($oldSecret)))->toBeFalse();
});
