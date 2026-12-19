<?php

declare(strict_types=1);

use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * API test conventions, for every later endpoint test:
 *  - call with getJson/postJson so the Accept header is JSON;
 *  - assert the status AND the stable error `code`, never the human `message`;
 *  - protected endpoints get an unauthenticated 401 test, a Tenant B 404/403 test and a happy path
 *    using Sanctum::actingAs or a real token;
 *  - errors always carry the request id, and unexpected failures never leak internals.
 */

beforeEach(function (): void {
    Route::middleware('api')->prefix('api/v1/_test')->group(function (): void {
        Route::get('protected', fn () => response()->json(['ok' => true]))->middleware('auth:sanctum');
        Route::post('validated', fn (Request $request) => $request->validate(['name' => 'required|string']));
        Route::get('boom', fn () => throw new RuntimeException('secret database password hunter2'));
    });
});

it('answers the health probe with nothing but a status', function (): void {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok'])
        ->assertHeader('X-Request-Id');
});

it('returns a stable not_found error for an unknown API path, in the shared shape', function (): void {
    $response = $this->getJson('/api/v1/nope')->assertNotFound();

    expect($response->json('error.code'))->toBe('not_found')
        ->and($response->json('error.message'))->toBeString()->not->toBeEmpty()
        ->and($response->json('error.request_id'))->toBe($response->headers->get('X-Request-Id'));
});

it('returns method_not_allowed with the Allow header', function (): void {
    $this->postJson('/api/v1/health')
        ->assertStatus(405)
        ->assertJsonPath('error.code', 'method_not_allowed')
        ->assertHeader('Allow');
});

it('returns unauthenticated for a protected endpoint without a token', function (): void {
    $this->getJson('/api/v1/_test/protected')
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});

describe('API tokens belong to one school', function (): void {
    beforeEach(function (): void {
        $this->schoolA = Tenant::factory()->create(['slug' => 'api-school-a']);
        $this->schoolB = Tenant::factory()->create(['slug' => 'api-school-b']);
        $this->user = User::factory()->create();
        $this->token = Tenancy::run($this->schoolA->id, fn () => $this->user->createToken('test')->plainTextToken);
    });

    it('accepts a real token on its own school host and rejects a wrong one', function (): void {
        expect($this->token)->toMatch('/^\d+\|ptx_/');

        $this->withToken($this->token)->getJson('http://api-school-a.localhost/api/v1/_test/protected')->assertOk()->assertJson(['ok' => true]);

        // The guard caches the user within one test process; reset it so the next call authenticates afresh.
        $this->app['auth']->forgetGuards();
        $this->withToken('1|ptx_not-a-real-token')->getJson('http://api-school-a.localhost/api/v1/_test/protected')->assertUnauthorized();
    });

    it('does not accept a token issued for another school', function (): void {
        $this->withToken($this->token)->getJson('http://api-school-b.localhost/api/v1/_test/protected')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    });

    it('does not accept a school token on the central domain, where no school is set', function (): void {
        $this->withToken($this->token)->getJson('http://localhost/api/v1/_test/protected')->assertUnauthorized();
    });

    it('stores the token against the school and the user as ULIDs', function (): void {
        $row = Tenancy::run($this->schoolA->id, fn () => $this->user->tokens()->first());

        expect($row->tenant_id)->toBe($this->schoolA->id)
            ->and($this->user->getKey())->toMatch('/^[0-9a-z]{26}$/');
    });

    it('rejects an expired token', function (): void {
        $this->travel(31)->days();

        $this->withToken($this->token)->getJson('http://api-school-a.localhost/api/v1/_test/protected')->assertUnauthorized();
    });
});

it('gives tokens a finite default lifetime', function (): void {
    expect(config('sanctum.expiration'))->toBeInt()->toBeGreaterThan(0);
});
it('returns validation_failed with per-field errors', function (): void {
    $this->postJson('/api/v1/_test/validated', [])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['code', 'message', 'request_id'], 'errors' => ['name']]);
});

it('never leaks the message of an unexpected exception', function (): void {
    $response = $this->getJson('/api/v1/_test/boom')->assertStatus(500);

    expect($response->json('error.code'))->toBe('server_error')
        ->and($response->getContent())->not->toContain('hunter2')
        ->and($response->getContent())->not->toContain('RuntimeException');
});

it('has a message for every error code in English and Swahili', function (): void {
    $codes = ['validation_failed', 'unauthenticated', 'forbidden', 'not_found', 'method_not_allowed', 'bad_request', 'conflict', 'session_expired', 'unprocessable', 'too_many_requests', 'service_unavailable', 'http_error', 'server_error'];

    foreach (['en', 'sw'] as $locale) {
        foreach ($codes as $code) {
            expect(trans("api.errors.{$code}", [], $locale))->not->toBe("api.errors.{$code}");
        }
    }
});
