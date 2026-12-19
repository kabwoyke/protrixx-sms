<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\IssueOtp;
use App\Domain\Identity\Actions\VerifyOtp;
use App\Domain\Identity\Contracts\SmsGateway;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Models\OtpCode;
use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Identity\Services\UnconfiguredSmsGateway;
use Illuminate\Support\Facades\RateLimiter;

const OTP_PHONE = '+254700000021';

beforeEach(function (): void {
    FakeSmsGateway::reset();
    RateLimiter::clear('otp:issue:'.hash('sha256', OTP_PHONE.'password_reset'));
});

describe('issuing', function (): void {
    it('sends a 6-digit code by SMS and stores only its hash', function (): void {
        expect(app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset'))->toBeTrue();

        $code = FakeSmsGateway::lastCodeFor(OTP_PHONE);
        $row = OtpCode::query()->sole();

        expect($code)->toMatch('/^\d{6}$/')
            ->and($row->code_hash)->not->toContain($code)
            ->and($row->phone)->toBe(OTP_PHONE)
            ->and($row->expires_at->isFuture())->toBeTrue();
    });

    it('cancels the previous code when a new one is issued', function (): void {
        app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset');
        $first = FakeSmsGateway::lastCodeFor(OTP_PHONE);
        app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset');

        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', $first))->toBeFalse();
    });

    it('limits how many codes one phone can be sent', function (): void {
        foreach (range(1, IssueOtp::MAX_PER_WINDOW) as $i) {
            app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset');
        }

        expect(fn () => app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset'))->toThrow(TooManyAttempts::class);
    });

    it('does nothing and says so when no SMS provider is available', function (): void {
        app()->bind(SmsGateway::class, fn () => new UnconfiguredSmsGateway);

        expect(app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset'))->toBeFalse()
            ->and(OtpCode::query()->count())->toBe(0);
    });

    it('is unavailable in production, where no provider is configured', function (): void {
        $this->app['env'] = 'production';

        expect(app(SmsGateway::class))->toBeInstanceOf(UnconfiguredSmsGateway::class)
            ->and(app(SmsGateway::class)->isAvailable())->toBeFalse();
    });

    it('refuses to send through the unconfigured gateway', function (): void {
        expect(fn () => (new UnconfiguredSmsGateway)->send(OTP_PHONE, 'x'))->toThrow(RuntimeException::class);
    });
});

describe('verifying', function (): void {
    beforeEach(function (): void {
        app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset');
        $this->code = FakeSmsGateway::lastCodeFor(OTP_PHONE);
    });

    it('accepts the right code once', function (): void {
        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', $this->code))->toBeTrue()
            ->and(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', $this->code))->toBeFalse();
    });

    it('rejects a wrong code, a code for another phone and a code for another purpose', function (): void {
        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', '000000'))->toBeFalse()
            ->and(app(VerifyOtp::class)->handle('+254700000022', 'password_reset', $this->code))->toBeFalse()
            ->and(app(VerifyOtp::class)->handle(OTP_PHONE, 'login', $this->code))->toBeFalse();
    });

    it('burns the code after too many wrong guesses, even if the next guess is right', function (): void {
        foreach (range(1, VerifyOtp::MAX_ATTEMPTS) as $i) {
            app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', '000000');
        }

        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', $this->code))->toBeFalse();
    });

    it('rejects an expired code', function (): void {
        $this->travel(IssueOtp::TTL_MINUTES + 1)->minutes();

        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', $this->code))->toBeFalse();
    });

    it('tolerates spaces around the code', function (): void {
        expect(app(VerifyOtp::class)->handle(OTP_PHONE, 'password_reset', " {$this->code} "))->toBeTrue();
    });
});

it('prunes codes a day after they expire', function (): void {
    app(IssueOtp::class)->handle(OTP_PHONE, 'password_reset');
    $this->travel(IssueOtp::TTL_MINUTES + 60 * 25)->minutes();

    $this->artisan('model:prune', ['--model' => OtpCode::class])->assertSuccessful();

    expect(OtpCode::query()->count())->toBe(0);
});
