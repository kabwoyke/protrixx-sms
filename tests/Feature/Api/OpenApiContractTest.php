<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/**
 * The committed OpenAPI document is the reviewed API contract. Changing an endpoint changes the
 * generated document, so this test fails until the diff is regenerated and reviewed:
 *
 *     composer openapi
 *
 * The title (APP_NAME) and server URL (APP_URL) differ per developer, so they are ignored here.
 */
it('matches the committed OpenAPI document', function (): void {
    $path = sys_get_temp_dir().'/protrixx-openapi-'.bin2hex(random_bytes(4)).'.json';

    Artisan::call('scramble:export', ['--path' => $path]);

    $generated = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $committed = json_decode((string) file_get_contents(base_path('docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR);
    unlink($path);

    foreach ([&$generated, &$committed] as &$document) {
        $document['info']['title'] = 'normalised';
        unset($document['servers']);
    }
    unset($document);

    expect($generated)->toEqual($committed);
});

it('documents the public endpoints and no internal test routes', function (): void {
    $committed = json_decode((string) file_get_contents(base_path('docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($committed['paths']))->toBe(['/v1/sync/assessments/{assessment}', '/v1/sync/assessments/{assessment}/results', '/v1/auth/token', '/v1/health']);
});
