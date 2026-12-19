<?php

declare(strict_types=1);

namespace App\Domain\Platform\Services;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Platform\Models\PlatformAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;

/**
 * Two-stage console sign-in. Stage one proves the password and parks the admin in the session as
 * "pending": that alone opens nothing. Stage two proves the authenticator (or a recovery code)
 * and only then signs the admin in. An admin without two-step verification is walked through
 * enrolment first, so it cannot be skipped. Every failure is throttled and audited.
 */
final class ConsoleSignIn
{
    public const PENDING_KEY = 'console.pending_admin';

    public const PENDING_AT_KEY = 'console.pending_at';

    private const PENDING_MINUTES = 10;

    private const TWO_FACTOR_ATTEMPTS = 5;

    private const TWO_FACTOR_WINDOW = 900;

    public function __construct(
        private readonly LoginThrottle $throttle,
        private readonly PlatformTwoFactor $twoFactor,
        private readonly RecordAudit $audit,
    ) {}

    /**
     * Stage one. Returns false for a wrong email or password, without saying which.
     *
     * @throws TooManyAttempts
     */
    public function checkPassword(string $email, string $password, ?string $ip): bool
    {
        $email = mb_strtolower(trim($email));
        $hash = hash_hmac('sha256', 'console:'.$email, (string) config('app.key'));

        $this->throttle->ensureNotLimited($hash, $ip);

        $admin = PlatformAdmin::query()->where('email', $email)->first();
        // Always hash-check something, so a missing account takes as long as a wrong password.
        $valid = Hash::check($password, $admin->password ?? Hash::make('not-a-real-password'));

        if ($admin === null || ! $valid || $admin->isDisabled()) {
            $this->throttle->recordFailure($hash, $ip);
            $this->audit->handle('platform.login_failed', after: ['identifier_hash' => $hash], actor: AuditActor::system(), tenantId: null, ip: $ip);

            return false;
        }

        $this->throttle->clear($hash);
        Session::regenerate();
        Session::put(self::PENDING_KEY, $admin->id);
        Session::put(self::PENDING_AT_KEY, now()->getTimestamp());

        return true;
    }

    public function pendingAdmin(): ?PlatformAdmin
    {
        $id = Session::get(self::PENDING_KEY);
        $at = Session::get(self::PENDING_AT_KEY);

        if (! is_string($id) || ! is_int($at) || now()->getTimestamp() - $at > self::PENDING_MINUTES * 60) {
            $this->forgetPending();

            return null;
        }

        $admin = PlatformAdmin::query()->find($id);

        return $admin === null || $admin->isDisabled() ? null : $admin;
    }

    /**
     * Stage two for an enrolled admin.
     *
     * @throws TooManyAttempts
     */
    public function completeWithCode(PlatformAdmin $admin, string $input, ?string $ip): bool
    {
        $key = 'console-2fa:'.$admin->id;

        if (RateLimiter::tooManyAttempts($key, self::TWO_FACTOR_ATTEMPTS)) {
            throw new TooManyAttempts(RateLimiter::availableIn($key));
        }

        $kind = $this->twoFactor->verify($admin, $input);

        if ($kind === null) {
            RateLimiter::hit($key, self::TWO_FACTOR_WINDOW);
            $this->audit->handle('platform.two_factor_failed', actor: AuditActor::platformAdmin($admin->id), tenantId: null, ip: $ip);

            return false;
        }

        RateLimiter::clear($key);

        if ($kind === 'recovery') {
            $this->audit->handle('platform.recovery_code_used', actor: AuditActor::platformAdmin($admin->id), tenantId: null, ip: $ip);
        }

        $this->signIn($admin, $ip);

        return true;
    }

    /**
     * Stage two for an admin who is still enrolling: the first valid code finishes enrolment.
     *
     * @return list<string>|null the recovery codes to show once, or null if the code was wrong
     *
     * @throws TooManyAttempts
     */
    public function completeEnrolment(PlatformAdmin $admin, string $code, ?string $ip): ?array
    {
        $key = 'console-2fa:'.$admin->id;

        if (RateLimiter::tooManyAttempts($key, self::TWO_FACTOR_ATTEMPTS)) {
            throw new TooManyAttempts(RateLimiter::availableIn($key));
        }

        $codes = $this->twoFactor->confirm($admin, $code);

        if ($codes === null) {
            RateLimiter::hit($key, self::TWO_FACTOR_WINDOW);

            return null;
        }

        RateLimiter::clear($key);
        $this->audit->handle('platform.two_factor_enabled', actor: AuditActor::platformAdmin($admin->id), tenantId: null, ip: $ip);
        $this->signIn($admin, $ip);

        return $codes;
    }

    public function signOut(): void
    {
        $id = Auth::guard('platform')->id();

        if (is_string($id)) {
            $this->audit->handle('platform.logout', actor: AuditActor::platformAdmin($id), tenantId: null);
        }

        Auth::guard('platform')->logout();
        Session::invalidate();
        Session::regenerateToken();
    }

    private function signIn(PlatformAdmin $admin, ?string $ip): void
    {
        $this->forgetPending();
        Session::regenerate();
        Auth::guard('platform')->login($admin);
        $admin->forceFill(['last_login_at' => now()])->save();

        $this->audit->handle('platform.login', actor: AuditActor::platformAdmin($admin->id), tenantId: null, ip: $ip);
    }

    private function forgetPending(): void
    {
        Session::forget([self::PENDING_KEY, self::PENDING_AT_KEY]);
    }
}
