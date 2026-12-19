<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Identity\Actions\ChangePassword;
use App\Domain\Identity\Actions\EndOtherSessions;
use App\Domain\Identity\Actions\RequestPasswordReset;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Models\UserSession;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'audit-a']);
    $this->user = User::factory()->create(['email' => 'auditme@example.test', 'password' => 'correct-horse-9']);
    Tenancy::run($this->school->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->user->id]));
    $this->actions = fn () => Tenancy::run($this->school->id, fn () => AuditLog::query()->orderBy('id')->pluck('action')->all());
    $this->rows = fn (string $action) => Tenancy::run($this->school->id, fn () => AuditLog::query()->where('action', $action)->get());
});

afterEach(fn () => Tenancy::clear());

it('records sign-in, failed sign-in and lockout without the typed identifier', function (): void {
    Tenancy::run($this->school->id, function (): void {
        $authenticate = app(AuthenticateUser::class);
        $authenticate->handle('auditme@example.test', 'correct-horse-9', '203.0.113.20');
        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            $authenticate->handle('auditme@example.test', 'wrong', '203.0.113.20');
        }
        try {
            $authenticate->handle('auditme@example.test', 'wrong', '203.0.113.20');
        } catch (TooManyAttempts) {
        }
    });

    $actions = array_count_values(($this->actions)());
    $failed = ($this->rows)('auth.login_failed')->first();

    expect($actions['auth.login'])->toBe(1)
        ->and($actions['auth.login_failed'])->toBe(LoginThrottle::PER_IDENTIFIER)
        ->and($actions['auth.locked_out'])->toBe(1)
        ->and($failed->actor_type)->toBe('system')
        ->and($failed->ip)->toBe('203.0.113.20')
        ->and($failed->after['reason'])->toBe('invalid_credentials')
        ->and($failed->after['identifier_hash'])->toHaveLength(64)
        ->and(json_encode(($this->rows)('auth.login')->all()))->not->toContain('auditme');
    expect(Tenancy::run($this->school->id, fn () => AuditLog::query()->get()->toJson()))->not->toContain('auditme@example.test');
});

it('records the user as the actor of a successful sign-in', function (): void {
    Tenancy::run($this->school->id, fn () => app(AuthenticateUser::class)->handle('auditme@example.test', 'correct-horse-9', '203.0.113.21'));

    $row = ($this->rows)('auth.login')->sole();

    expect($row->actor_type)->toBe('user')->and($row->actor_id)->toBe($this->user->id);
});

it('records a password change, a reset request and device sign-outs', function (): void {
    Notification::fake();

    Tenancy::run($this->school->id, function (): void {
        app(RequestPasswordReset::class)->handle('auditme@example.test');
        UserSession::query()->insert(['id' => 's1', 'user_id' => $this->user->id, 'payload' => 'x', 'last_activity' => time()]);
        UserSession::query()->insert(['id' => 's2', 'user_id' => $this->user->id, 'payload' => 'x', 'last_activity' => time()]);
        app(EndOtherSessions::class)->one($this->user, 's1');
        app(ChangePassword::class)->handle($this->user, 'a-brand-new-pass-7', 's2');
    });

    expect(($this->actions)())->toContain('auth.password_reset_requested', 'auth.session_revoked', 'auth.password_changed')
        ->and(($this->rows)('auth.password_reset_requested')->sole()->after)->toBe(['via' => 'email']);
});

it('does not record a reset request for an unknown address', function (): void {
    Notification::fake();
    Tenancy::run($this->school->id, fn () => app(RequestPasswordReset::class)->handle('stranger@example.test'));

    expect(($this->actions)())->not->toContain('auth.password_reset_requested');
});

it('records turning two-step verification on and off and using a recovery code', function (): void {
    $service = app(TwoFactor::class);

    Tenancy::run($this->school->id, function () use ($service): void {
        $setup = $service->beginEnrolment($this->user);
        $codes = $service->confirmEnrolment($this->user, (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->getTimestamp(), 30)));
        $service->verifyChallenge($this->user, $codes[0]);
        $service->disable($this->user);
    });

    expect(array_values(array_filter(($this->actions)(), fn (string $a) => str_starts_with($a, 'auth.two_factor') || $a === 'auth.recovery_code_used')))
        ->toBe(['auth.two_factor_enabled', 'auth.recovery_code_used', 'auth.two_factor_disabled']);
});

it('records token issue and revoke over the API, and logout on the web', function (): void {
    $payload = ['identifier' => 'auditme@example.test', 'password' => 'correct-horse-9', 'device_name' => 'Pixel'];
    $token = $this->postJson('http://audit-a.localhost/api/v1/auth/token', $payload)->assertCreated()->json('data.token');
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->deleteJson('http://audit-a.localhost/api/v1/auth/token')->assertNoContent();

    $this->actingAs($this->user)->post('http://audit-a.localhost/logout')->assertRedirect();

    expect(($this->actions)())->toContain('auth.token_issued', 'auth.token_revoked', 'auth.logout');
});
