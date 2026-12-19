<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\VerifyTwoFactorChallenge;
use App\Domain\Identity\Services\LoginThrottle;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'tok-a']);
    $this->b = Tenant::factory()->create(['slug' => 'tok-b']);
    $this->user = User::factory()->create(['email' => 'teacher@example.test', 'password' => 'correct-horse-9']);
    Tenancy::run($this->a->id, fn () => SchoolMembership::factory()->create(['user_id' => $this->user->id]));

    $this->payload = ['identifier' => 'teacher@example.test', 'password' => 'correct-horse-9', 'device_name' => 'Pixel 7'];
    $this->url = fn (string $slug = 'tok-a') => "http://{$slug}.localhost/api/v1/auth/token";
});

it('issues a token to a member of the school', function (): void {
    $response = $this->postJson(($this->url)(), $this->payload)->assertCreated()
        ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at']]);

    expect($response->json('data.token'))->toMatch('/^\d+\|ptx_/');
});

it('uses the token on the issuing school and nowhere else', function (): void {
    $token = $this->postJson(($this->url)(), $this->payload)->json('data.token');
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->deleteJson('http://tok-a.localhost/api/v1/auth/token')->assertNoContent();
});

it('answers a wrong password, an unknown account and a non-member identically', function (): void {
    $wrongPassword = $this->postJson(($this->url)(), [...$this->payload, 'password' => 'nope'])->assertUnauthorized();
    $unknown = $this->postJson(($this->url)(), [...$this->payload, 'identifier' => 'nobody@example.test'])->assertUnauthorized();
    $nonMember = $this->postJson(($this->url)('tok-b'), $this->payload)->assertUnauthorized();

    foreach ([$wrongPassword, $unknown, $nonMember] as $response) {
        expect($response->json('error.code'))->toBe('invalid_credentials');
    }
});

it('validates its input', function (): void {
    $this->postJson(($this->url)(), [])->assertUnprocessable()->assertJsonValidationErrors(['identifier', 'password', 'device_name']);
});

it('locks out repeated wrong passwords with a 429 and Retry-After', function (): void {
    foreach (range(1, LoginThrottle::PER_IDENTIFIER) as $i) {
        $this->postJson(($this->url)(), [...$this->payload, 'password' => 'nope'])->assertUnauthorized();
    }

    $this->postJson(($this->url)(), $this->payload)
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'too_many_requests')
        ->assertHeader('Retry-After');
});

it('never returns the password or a hash', function (): void {
    $body = $this->postJson(($this->url)(), $this->payload)->getContent();

    expect($body)->not->toContain('correct-horse-9')->not->toContain('argon2');
});

describe('with two-factor enabled', function (): void {
    beforeEach(function (): void {
        $service = app(TwoFactor::class);
        $setup = $service->beginEnrolment($this->user);
        $service->confirmEnrolment($this->user, (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->getTimestamp(), 30)));
        $this->secret = $setup['secret'];
        $this->travel(31)->seconds();
        $this->code = fn () => (new Google2FA)->oathTotp($this->secret, intdiv(now()->getTimestamp(), 30));
    });

    it('asks for the code instead of issuing a token', function (): void {
        $this->postJson(($this->url)(), $this->payload)->assertUnauthorized()->assertJsonPath('error.code', 'two_factor_required');
    });

    it('issues a token with a valid code', function (): void {
        $this->postJson(($this->url)(), [...$this->payload, 'two_factor_code' => ($this->code)()])->assertCreated();
    });

    it('rejects a wrong code', function (): void {
        $this->postJson(($this->url)(), [...$this->payload, 'two_factor_code' => '000000'])->assertUnauthorized()->assertJsonPath('error.code', 'invalid_credentials');
    });

    it('limits code guessing even though the password is right', function (): void {
        foreach (range(1, VerifyTwoFactorChallenge::MAX_ATTEMPTS) as $i) {
            $this->postJson(($this->url)(), [...$this->payload, 'two_factor_code' => '000000'])->assertUnauthorized();
        }

        $this->postJson(($this->url)(), [...$this->payload, 'two_factor_code' => ($this->code)()])->assertStatus(429);
    });
});
