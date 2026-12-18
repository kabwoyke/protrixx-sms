<?php

declare(strict_types=1);

use App\Models\User;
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

it('accepts a real Sanctum token and rejects a wrong one', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    expect($token)->toStartWith('1|ptx_');

    $this->withToken($token)->getJson('/api/v1/_test/protected')->assertOk()->assertJson(['ok' => true]);

    // The guard caches the user within one test process; reset it so the next call authenticates afresh.
    $this->app['auth']->forgetGuards();
    $this->withToken('1|ptx_not-a-real-token')->getJson('/api/v1/_test/protected')->assertUnauthorized();
});

it('rejects an expired token', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->travel(31)->days();

    $this->withToken($token)->getJson('/api/v1/_test/protected')->assertUnauthorized();
});

it('gives tokens a finite default lifetime', function (): void {
    expect(config('sanctum.expiration'))->toBeInt()->toBeGreaterThan(0);
});

it('issues tokens to ULID users and stores the owner as a ULID', function (): void {
    $user = User::factory()->create();
    $user->createToken('test');

    expect($user->getKey())->toMatch('/^[0-9a-z]{26}$/')
        ->and($user->tokens()->count())->toBe(1);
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
