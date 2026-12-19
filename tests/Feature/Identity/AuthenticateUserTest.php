<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Identity\Events\LoginFailed;
use App\Domain\Identity\Events\LoginLockedOut;
use App\Domain\Identity\Events\LoginSucceeded;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function (): void {
    RateLimiter::clear('x');
    $this->school = Tenant::factory()->create();
    $this->other = Tenant::factory()->create();

    $this->member = User::factory()->create(['email' => 'amina@example.test', 'password' => 'correct-horse-9']);
    $this->phoneUser = User::factory()->phoneOnly('+254700000011')->create(['password' => 'correct-horse-9']);
    $this->outsider = User::factory()->create(['email' => 'outsider@example.test', 'password' => 'correct-horse-9']);

    Tenancy::run($this->school->id, function (): void {
        SchoolMembership::factory()->create(['user_id' => $this->member->id]);
        SchoolMembership::factory()->create(['user_id' => $this->phoneUser->id]);
    });
    Tenancy::run($this->other->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->outsider->id]));

    $this->login = fn (string $id, string $pw, string $ip = '203.0.113.5') => Tenancy::run(
        $this->school->id,
        fn () => app(AuthenticateUser::class)->handle($id, $pw, $ip),
    );
});

afterEach(fn () => Tenancy::clear());

describe('who can sign in', function (): void {
    it('accepts an email and password, in any letter case', function (): void {
        expect(($this->login)('Amina@Example.TEST', 'correct-horse-9')?->id)->toBe($this->member->id);
    });

    it('accepts a phone number in any Kenyan format', function (string $typed): void {
        expect(($this->login)($typed, 'correct-horse-9')?->id)->toBe($this->phoneUser->id);
    })->with(['0700000011', '+254700000011', '254700000011', '0700 000 011']);

    it('rejects a wrong password', function (): void {
        expect(($this->login)('amina@example.test', 'wrong'))->toBeNull();
    });

    it('rejects an unknown account', function (): void {
        expect(($this->login)('nobody@example.test', 'correct-horse-9'))->toBeNull();
    });

    it('rejects a person who is not a member of this school, even with the right password', function (): void {
        expect(($this->login)('outsider@example.test', 'correct-horse-9'))->toBeNull();
    });

    it('rejects a suspended membership', function (): void {
        Tenancy::run($this->school->id, fn () => SchoolMembership::query()->where('user_id', $this->member->id)->update(['status' => 'suspended']));

        expect(($this->login)('amina@example.test', 'correct-horse-9'))->toBeNull();
    });

    it('rejects input that is not an email or phone', function (string $typed): void {
        expect(($this->login)($typed, 'correct-horse-9'))->toBeNull();
    })->with(['', 'amina', '12345']);

    it('requires a school: with no tenant context it fails closed', function (): void {
        expect(fn () => app(AuthenticateUser::class)->handle('amina@example.test', 'correct-horse-9', '203.0.113.5'))
            ->toThrow(NoTenantContext::class);
    });
});

describe('passwords', function (): void {
    it('are stored with argon2id', function (): void {
        expect($this->member->fresh()->password)->toStartWith('$argon2id$');
    });

    it('from another algorithm are refused as a wrong password, not a server error', function (): void {
        User::query()->whereKey($this->member->id)->update(['password' => password_hash('correct-horse-9', PASSWORD_BCRYPT)]);

        expect(($this->login)('amina@example.test', 'correct-horse-9'))->toBeNull();
    });
});

describe('throttling and lockout', function (): void {
    it('locks an account after repeated failures, even for the right password', function (): void {
        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            expect(($this->login)('amina@example.test', 'wrong'))->toBeNull();
        }

        expect(fn () => ($this->login)('amina@example.test', 'correct-horse-9'))->toThrow(TooManyAttempts::class);
    });

    it('reports how long to wait', function (): void {
        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            ($this->login)('amina@example.test', 'wrong');
        }

        try {
            ($this->login)('amina@example.test', 'wrong');
            $this->fail('Expected a lockout.');
        } catch (TooManyAttempts $e) {
            expect($e->retryAfterSeconds)->toBeGreaterThan(0)->toBeLessThanOrEqual(LoginThrottle::WINDOW_SECONDS);
        }
    });

    it('does not lock other accounts when one is locked', function (): void {
        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            ($this->login)('amina@example.test', 'wrong', '203.0.113.7');
        }

        expect(($this->login)('0700000011', 'correct-horse-9', '203.0.113.8'))->not->toBeNull();
    });

    it('locks an IP address that tries many different accounts', function (): void {
        foreach (range(1, LoginThrottle::PER_IP) as $i) {
            ($this->login)("guess{$i}@example.test", 'wrong', '198.51.100.9');
        }

        expect(fn () => ($this->login)('amina@example.test', 'correct-horse-9', '198.51.100.9'))->toThrow(TooManyAttempts::class);
    });

    it('clears the failure count after a successful sign-in', function (): void {
        foreach (range(1, LoginThrottle::PER_IDENTIFIER - 1) as $i) {
            ($this->login)('amina@example.test', 'wrong');
        }
        expect(($this->login)('amina@example.test', 'correct-horse-9'))->not->toBeNull();

        foreach (range(1, LoginThrottle::PER_IDENTIFIER - 1) as $i) {
            ($this->login)('amina@example.test', 'wrong');
        }
        expect(($this->login)('amina@example.test', 'correct-horse-9'))->not->toBeNull();
    });

    it('counts a non-member as a failure too, so membership cannot be probed', function (): void {
        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            ($this->login)('outsider@example.test', 'correct-horse-9');
        }

        expect(fn () => ($this->login)('outsider@example.test', 'correct-horse-9'))->toThrow(TooManyAttempts::class);
    });
});

describe('events carry no personal data', function (): void {
    it('announces success, failure and lockout with ids and hashes only', function (): void {
        Event::fake([LoginSucceeded::class, LoginFailed::class, LoginLockedOut::class]);

        ($this->login)('amina@example.test', 'wrong');
        ($this->login)('amina@example.test', 'correct-horse-9');

        Event::assertDispatched(LoginFailed::class, fn (LoginFailed $e) => $e->reason === 'invalid_credentials'
            && ! str_contains($e->identifierHash, 'amina'));
        Event::assertDispatched(LoginSucceeded::class, fn (LoginSucceeded $e) => $e->userId === $this->member->id);
    });

    it('announces a lockout', function (): void {
        Event::fake([LoginLockedOut::class, LoginFailed::class]);

        foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
            ($this->login)('amina@example.test', 'wrong');
        }
        try {
            ($this->login)('amina@example.test', 'wrong');
        } catch (TooManyAttempts) {
        }

        Event::assertDispatched(LoginLockedOut::class);
    });

    it('distinguishes why it failed only in the event, not to the caller', function (): void {
        Event::fake([LoginFailed::class]);

        ($this->login)('outsider@example.test', 'correct-horse-9');

        Event::assertDispatched(LoginFailed::class, fn (LoginFailed $e) => $e->reason === 'not_a_member');
    });
});
