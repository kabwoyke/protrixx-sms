<?php

declare(strict_types=1);

use App\Domain\Access\TenantTeamResolver;
use App\Domain\Identity\Actions\IssueOtp;
use App\Domain\Identity\Actions\VerifyOtp;
use App\Domain\Identity\Models\OtpCode;
use App\Domain\Identity\Models\UserTwoFactor;
use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Identity\Support\DeviceLabel;
use App\Domain\Platform\Models\Organization;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\RateLimiter;

afterEach(fn () => Tenancy::clear());

describe('the role team follows the school', function (): void {
    it('reads the school from tenancy and ignores attempts to set another', function (): void {
        $a = Tenant::factory()->create();
        $b = Tenant::factory()->create();
        $resolver = new TenantTeamResolver;

        expect($resolver->getPermissionsTeamId())->toBeNull();

        Tenancy::set($a->id);
        $resolver->setPermissionsTeamId($b->id);

        expect($resolver->getPermissionsTeamId())->toBe($a->id);
    });
});

describe('one-time codes', function (): void {
    beforeEach(function (): void {
        FakeSmsGateway::reset();
        RateLimiter::clear('otp:issue:'.hash('sha256', '+254700000031login'));
    });

    it('burns a code once the guess limit is used up, even for the right code afterwards', function (): void {
        app(IssueOtp::class)->handle('+254700000031', 'login');
        $code = FakeSmsGateway::lastCodeFor('+254700000031');
        $verify = app(VerifyOtp::class);

        for ($i = 0; $i < VerifyOtp::MAX_ATTEMPTS; $i++) {
            expect($verify->handle('+254700000031', 'login', '000000'))->toBeFalse();
        }

        expect($verify->handle('+254700000031', 'login', (string) $code))->toBeFalse()
            ->and(OtpCode::query()->whereNull('consumed_at')->count())->toBe(0);
    });

    it('refuses a code that is already past the guess limit without consuming a guess', function (): void {
        app(IssueOtp::class)->handle('+254700000031', 'login');
        $otp = OtpCode::query()->sole();
        $otp->forceFill(['attempts' => VerifyOtp::MAX_ATTEMPTS])->save();

        expect(app(VerifyOtp::class)->handle('+254700000031', 'login', (string) FakeSmsGateway::lastCodeFor('+254700000031')))->toBeFalse()
            ->and($otp->fresh()->consumed_at)->not->toBeNull();
    });

    it('finds the latest code for a phone and nothing for an unknown one', function (): void {
        app(FakeSmsGateway::class)->send('+254700000032', 'Your code is 123456 ok');
        app(FakeSmsGateway::class)->send('+254700000032', 'Your code is 654321 ok');

        expect(FakeSmsGateway::lastCodeFor('+254700000032'))->toBe('654321')
            ->and(FakeSmsGateway::lastCodeFor('+254700000099'))->toBeNull();
    });
});

describe('device labels', function (): void {
    it('names common browsers and systems', function (string $agent, string $browser, string $system): void {
        expect(DeviceLabel::from($agent))->toBe(__('ui.account.devices.label', ['browser' => $browser, 'system' => $system]));
    })->with([
        'chrome android' => ['Mozilla/5.0 (Linux; Android 14) Chrome/120.0 Mobile Safari/537.36', 'Chrome', 'Android'],
        'firefox windows' => ['Mozilla/5.0 (Windows NT 10.0) Gecko Firefox/121.0', 'Firefox', 'Windows'],
        'edge windows' => ['Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537 Edg/120', 'Edge', 'Windows'],
        'opera linux' => ['Mozilla/5.0 (X11; Linux x86_64) Chrome/120 OPR/105', 'Opera', 'Linux'],
        'safari iphone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17) Safari/604', 'Safari', 'iOS'],
        'safari mac' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14) Safari/605', 'Safari', 'macOS'],
    ]);

    it('falls back kindly', function (): void {
        expect(DeviceLabel::from('curl/8'))->toBe(__('ui.account.devices.browser'))
            ->and(DeviceLabel::from(null))->toBe(__('ui.account.devices.unknown'))
            ->and(DeviceLabel::from(''))->toBe(__('ui.account.devices.unknown'));
    });
});

describe('model relations', function (): void {
    it('links two-factor settings to their person, and says whether they are confirmed', function (): void {
        $user = User::factory()->create();
        $setting = UserTwoFactor::query()->create(['user_id' => $user->id, 'secret' => 'ABC', 'recovery_codes' => []]);

        expect($setting->user->is($user))->toBeTrue()->and($setting->isConfirmed())->toBeFalse();

        $setting->forceFill(['confirmed_at' => now()])->save();

        expect($setting->fresh()->isConfirmed())->toBeTrue();
    });

    it('links a person to their memberships within a school, and a school to its group', function (): void {
        $school = Tenant::factory()->create(['organization_id' => ($group = Organization::factory()->create())->id]);
        $user = User::factory()->create();
        Tenancy::run($school->id, fn () => SchoolMembership::factory()->create(['user_id' => $user->id]));

        expect(Tenancy::run($school->id, fn () => $user->memberships()->count()))->toBe(1)
            ->and($group->schools()->count())->toBe(1);
    });

    it('links a term to its year', function (): void {
        $school = Tenant::factory()->create();

        Tenancy::run($school->id, function (): void {
            $year = AcademicYear::factory()->create();
            $term = Term::factory()->create(['academic_year_id' => $year->id]);

            expect($term->academicYear->is($year))->toBeTrue();
        });
    });
});
