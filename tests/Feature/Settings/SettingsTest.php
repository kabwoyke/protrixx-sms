<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\AuditActor;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\Features;
use App\Domain\Settings\Models\TenantFeatureFlag;
use App\Domain\Settings\Models\TenantSetting;
use App\Domain\Settings\SettingCatalogue as S;
use App\Domain\Settings\TenantSettings;
use App\Livewire\Tenant\Settings\Index;
use App\Models\User;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    Cache::flush();
    $this->a = Tenant::factory()->create(['slug' => 'set-a']);
    $this->b = Tenant::factory()->create(['slug' => 'set-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    $this->head = User::factory()->create();
    $this->teacher = User::factory()->create();
    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'set-a']);
    SchoolMembership::factory()->create(['user_id' => $this->head->id]);
    SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    $this->head->assignRole('Principal');
    $this->teacher->assignRole('Class Teacher');
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('typed settings', function (): void {
    it('returns the default until a school changes it', function (): void {
        $settings = app(TenantSettings::class);

        expect($settings->get(S::REQUIRE_TWO_FACTOR_FOR_ADMINS))->toBeFalse()
            ->and($settings->get(S::DEFAULT_LOCALE))->toBe('en')
            ->and(TenantSetting::query()->count())->toBe(0);
    });

    it('stores a change, returns it typed, and audits before and after', function (): void {
        $this->actingAs($this->head);

        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, '1');

        expect(app(TenantSettings::class)->get(S::REQUIRE_TWO_FACTOR_FOR_ADMINS))->toBeTrue();
        $row = AuditLog::query()->where('action', 'settings.changed')->sole();
        expect($row->before)->toBe([S::REQUIRE_TWO_FACTOR_FOR_ADMINS => false])->and($row->after)->toBe([S::REQUIRE_TWO_FACTOR_FOR_ADMINS => true])->and($row->actor_id)->toBe($this->head->id);
    });

    it('can switch a bool back off (false is a value, not "missing")', function (): void {
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, true);
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, false);

        expect(app(TenantSettings::class)->get(S::REQUIRE_TWO_FACTOR_FOR_ADMINS))->toBeFalse()
            ->and(TenantSetting::query()->count())->toBe(1);
    });

    it('writes and audits nothing when the value is unchanged', function (): void {
        app(SetTenantSetting::class)->handle(S::DEFAULT_LOCALE, 'en');
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, false);

        expect(TenantSetting::query()->count())->toBe(0)->and(AuditLog::query()->where('action', 'settings.changed')->count())->toBe(0);
    });

    it('rejects values that break the setting\'s rules', function (string $key, mixed $value): void {
        expect(fn () => app(SetTenantSetting::class)->handle($key, $value))->toThrow(ValidationException::class);
        expect(TenantSetting::query()->count())->toBe(0);
    })->with([
        'locale not offered' => [S::DEFAULT_LOCALE, 'fr'],
        'locale of wrong type' => [S::DEFAULT_LOCALE, ['en']],
        'bool of wrong kind' => [S::REQUIRE_TWO_FACTOR_FOR_ADMINS, 'maybe'],
    ]);

    it('refuses a setting that does not exist', function (): void {
        expect(fn () => app(SetTenantSetting::class)->handle('made.up', 1))->toThrow(InvalidArgumentException::class);
        expect(fn () => app(TenantSettings::class)->get('made.up'))->toThrow(InvalidArgumentException::class);
    });

    it('keeps one school\'s values away from another', function (): void {
        app(SetTenantSetting::class)->handle(S::DEFAULT_LOCALE, 'sw');

        expect(Tenancy::run($this->b->id, fn () => app(TenantSettings::class)->get(S::DEFAULT_LOCALE)))->toBe('en')
            ->and(app(TenantSettings::class)->get(S::DEFAULT_LOCALE))->toBe('sw');
    });

    it('serves from the cache and drops it when a value is saved', function (): void {
        app(TenantSettings::class)->get(S::DEFAULT_LOCALE);
        DB::enableQueryLog();
        app(TenantSettings::class)->get(S::DEFAULT_LOCALE);
        app(TenantSettings::class)->get(S::REQUIRE_TWO_FACTOR_FOR_ADMINS);
        expect(DB::getQueryLog())->toBe([]);

        app(SetTenantSetting::class)->handle(S::DEFAULT_LOCALE, 'sw');
        expect(app(TenantSettings::class)->get(S::DEFAULT_LOCALE))->toBe('sw');
    });

    it('prefixes the cache key with the school so values cannot be shared by accident', function (): void {
        app(TenantSettings::class)->get(S::DEFAULT_LOCALE);

        expect(Cache::has('settings'))->toBeFalse()->and(Cache::has(Tenancy::cacheKey('settings')))->toBeTrue()
            ->and(Tenancy::cacheKey('settings'))->toContain($this->a->id);
    });

    it('fails closed without a school', function (): void {
        Tenancy::clear();

        expect(fn () => app(TenantSettings::class)->get(S::DEFAULT_LOCALE))->toThrow(NoTenantContext::class);
    });

    it('lists every setting with its effective value', function (): void {
        app(SetTenantSetting::class)->handle(S::DEFAULT_LOCALE, 'sw');

        expect(app(TenantSettings::class)->all())->toBe([S::REQUIRE_TWO_FACTOR_FOR_ADMINS => false, S::DEFAULT_LOCALE => 'sw', S::ADMISSION_NUMBER_FORMAT => '{NNNN}', S::LEGACY_SUBJECTS_MIN => 0, S::LEGACY_SUBJECTS_MAX => 0, S::RANKING_844 => true, S::RANKING_CBC => false, S::REPORT_CBC_WEIGHTS => '', S::REPORT_FEE_BALANCE => false, S::REPORT_FEE_GATING => false, S::AT_RISK_PERCENT => 0, S::TIMETABLE_DAYS => 5]);
    });
});

describe('feature flags', function (): void {
    it('are all off until switched on', function (): void {
        expect(Features::forCurrentSchool())->toBe(array_fill_keys(Features::all(), false));
    });

    it('are switched per school by the platform, and audited with who did it', function (): void {
        $platform = new AuditActor(AuditActor::PLATFORM_ADMIN, '01HZZZZZZZZZZZZZZZZZZZZZZZ');

        Features::set($this->b->id, Features::PARENT_PORTAL, true, $platform);

        expect(Tenancy::run($this->b->id, fn () => Features::enabled(Features::PARENT_PORTAL)))->toBeTrue()
            ->and(Features::enabled(Features::PARENT_PORTAL))->toBeFalse();
        $row = Tenancy::run($this->b->id, fn () => AuditLog::query()->where('action', 'feature.changed')->sole());
        expect($row->actor_type)->toBe('platform_admin')->and($row->after)->toBe([Features::PARENT_PORTAL => true])->and($row->tenant_id)->toBe($this->b->id);
    });

    it('can be switched off again and drop the cached answer immediately', function (): void {
        $platform = new AuditActor(AuditActor::PLATFORM_ADMIN, 'p1');
        Features::set($this->a->id, Features::SMS_NOTIFICATIONS, true, $platform);
        expect(Features::enabled(Features::SMS_NOTIFICATIONS))->toBeTrue();

        Features::set($this->a->id, Features::SMS_NOTIFICATIONS, false, $platform);

        expect(Features::enabled(Features::SMS_NOTIFICATIONS))->toBeFalse()->and(TenantFeatureFlag::query()->count())->toBe(1);
    });

    it('do nothing and audit nothing when already in that state', function (): void {
        Features::set($this->a->id, Features::PARENT_PORTAL, false, AuditActor::system());

        expect(AuditLog::query()->where('action', 'feature.changed')->count())->toBe(0);
    });

    it('refuse unknown flags', function (): void {
        expect(fn () => Features::enabled('made_up'))->toThrow(InvalidArgumentException::class);
        expect(fn () => Features::set($this->a->id, 'made_up', true, AuditActor::system()))->toThrow(InvalidArgumentException::class);
    });

    it('restores the previous school after switching one', function (): void {
        Features::set($this->b->id, Features::PARENT_PORTAL, true, AuditActor::system());

        expect(Tenancy::current())->toBe($this->a->id);
    });
});

describe('the settings screen', function (): void {
    it('shows current values and saves changes', function (): void {
        $this->actingAs($this->head);

        Livewire::test(Index::class)->assertSet('requireTwoFactor', false)->assertSet('defaultLocale', 'en')
            ->set('requireTwoFactor', true)->set('defaultLocale', 'sw')->call('save')->assertHasNoErrors()->assertSet('saved', true);

        expect(app(TenantSettings::class)->all())->toBe([S::REQUIRE_TWO_FACTOR_FOR_ADMINS => true, S::DEFAULT_LOCALE => 'sw', S::ADMISSION_NUMBER_FORMAT => '{NNNN}', S::LEGACY_SUBJECTS_MIN => 0, S::LEGACY_SUBJECTS_MAX => 0, S::RANKING_844 => true, S::RANKING_CBC => false, S::REPORT_CBC_WEIGHTS => '', S::REPORT_FEE_BALANCE => false, S::REPORT_FEE_GATING => false, S::AT_RISK_PERCENT => 0, S::TIMETABLE_DAYS => 5]);
    });

    it('rejects a language the product does not offer', function (): void {
        $this->actingAs($this->head);

        Livewire::test(Index::class)->set('defaultLocale', 'fr')->call('save')->assertHasErrors('defaultLocale')->assertSet('saved', false);

        expect(app(TenantSettings::class)->get(S::DEFAULT_LOCALE))->toBe('en');
    });

    it('is closed to people without the ability', function (): void {
        $this->actingAs($this->teacher);

        $this->get('http://set-a.localhost/settings')->assertForbidden();
        Livewire::test(Index::class)->assertForbidden();
    });
});

describe('requiring two-step verification for administrators', function (): void {
    it('lets everyone in while the setting is off', function (): void {
        $this->actingAs($this->head)->get('http://set-a.localhost/')->assertOk();
    });

    it('sends an administrator without it to the security page, but not a teacher', function (): void {
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, true);

        $this->actingAs($this->head)->get('http://set-a.localhost/')->assertRedirect('http://set-a.localhost/account/security');
        $this->actingAs($this->head)->get('http://set-a.localhost/roles')->assertRedirect('http://set-a.localhost/account/security');
        $this->actingAs($this->teacher)->get('http://set-a.localhost/')->assertOk();
    });

    it('keeps the security page and sign-out reachable so set-up can finish', function (): void {
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, true);

        $this->actingAs($this->head)->followingRedirects()->get('http://set-a.localhost/')->assertOk()->assertSee(__('ui.account.security.two_factor_required'));
        $this->actingAs($this->head)->get('http://set-a.localhost/account/security')->assertOk();
        $this->actingAs($this->head)->post('http://set-a.localhost/logout')->assertRedirect('http://set-a.localhost/login');
    });

    it('lets an administrator through once two-step verification is on', function (): void {
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, true);
        $service = app(TwoFactor::class);
        $setup = $service->beginEnrolment($this->head);
        $service->confirmEnrolment($this->head, (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->getTimestamp(), 30)));

        $this->actingAs($this->head)->get('http://set-a.localhost/')->assertOk();
    });

    it('only applies in the school that turned it on', function (): void {
        app(SetTenantSetting::class)->handle(S::REQUIRE_TWO_FACTOR_FOR_ADMINS, true);
        (new ProvisionSchoolRoles)->handle($this->b);
        Tenancy::run($this->b->id, function (): void {
            SchoolMembership::factory()->create(['user_id' => $this->head->id]);
            $this->head->assignRole('Principal');
        });

        $this->actingAs($this->head)->get('http://set-b.localhost/')->assertOk();
    });
});
