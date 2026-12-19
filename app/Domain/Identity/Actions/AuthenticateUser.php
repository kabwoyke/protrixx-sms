<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\LoginFailed;
use App\Domain\Identity\Events\LoginSucceeded;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Identity\Support\LoginIdentifier;
use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Checks an email-or-phone and a password for the CURRENT school. Succeeds only for an active
 * member of this school. Every failure looks the same to the caller (wrong password, unknown
 * account, not a member), takes similar time, and counts toward the lockout.
 */
final class AuthenticateUser
{
    private static ?string $dummyHash = null;

    public function __construct(private readonly LoginThrottle $throttle) {}

    /**
     * @throws TooManyAttempts
     */
    public function handle(string $typedIdentifier, string $password, ?string $ip): ?User
    {
        $identifier = LoginIdentifier::parse($typedIdentifier);
        $hash = $identifier?->hash() ?? LoginIdentifier::hashRaw($typedIdentifier);

        $this->throttle->ensureNotLimited($hash, $ip);

        $user = $identifier === null ? null : $this->findUser($identifier);

        // Always spend the cost of one hash check so timing does not reveal whether the account exists.
        $passwordOk = $this->passwordMatches($password, $user->password ?? self::dummyHash());

        if ($user === null || ! $passwordOk) {
            return $this->fail($hash, $ip, 'invalid_credentials');
        }

        if (! SchoolMembership::query()->where('user_id', $user->id)->where('status', 'active')->exists()) {
            return $this->fail($hash, $ip, 'not_a_member');
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        $this->throttle->clear($hash);
        event(new LoginSucceeded($user->id, $ip));

        return $user;
    }

    /**
     * Hashes are verified strictly (argon2id only). A stored hash in another algorithm makes the
     * hasher throw; that must read as a wrong password, never as a server error.
     */
    private function passwordMatches(string $password, string $hash): bool
    {
        try {
            return Hash::check($password, $hash);
        } catch (RuntimeException) {
            return false;
        }
    }

    private function findUser(LoginIdentifier $identifier): ?User
    {
        return User::query()->where($identifier->isPhone() ? 'phone' : 'email', $identifier->value)->first();
    }

    private function fail(string $hash, ?string $ip, string $reason): null
    {
        $this->throttle->recordFailure($hash, $ip);
        event(new LoginFailed($hash, $ip, $reason));

        return null;
    }

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make('not-a-real-password');
    }
}
