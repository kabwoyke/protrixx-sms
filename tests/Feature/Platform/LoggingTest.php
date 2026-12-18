<?php

declare(strict_types=1);

use App\Support\Logging\PrivacyTap;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;

/**
 * @return array{0: LoggerInterface, 1: string}
 */
function tappedLogger(): array
{
    // Taps only run for named channels (Log::build() skips them), so register a real one.
    $path = tempnam(sys_get_temp_dir(), 'plog');
    $name = 'privacy_test_'.bin2hex(random_bytes(4));
    config(["logging.channels.{$name}" => ['driver' => 'single', 'path' => $path, 'replace_placeholders' => true, 'tap' => [PrivacyTap::class]]]);

    return [Log::channel($name), $path];
}

/**
 * @return list<array<string, mixed>>
 */
function logLines(string $path): array
{
    return array_map(
        fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
        array_values(array_filter(explode("\n", (string) file_get_contents($path)))),
    );
}

afterEach(function (): void {
    Context::flush();
});

it('writes one JSON object per line', function (): void {
    [$logger, $path] = tappedLogger();

    $logger->info('hello', ['k' => 'v']);

    $lines = logLines($path);
    expect($lines)->toHaveCount(1)
        ->and($lines[0]['message'])->toBe('hello')
        ->and($lines[0]['context']['k'])->toBe('v')
        ->and($lines[0])->toHaveKeys(['level_name', 'datetime']);

    unlink($path);
});

it('keeps phone numbers and tokens out of the file, including via placeholders', function (): void {
    [$logger, $path] = tappedLogger();

    $logger->warning('SMS to {to} failed', ['to' => '0712345678', 'token' => 'abc123', 'learner' => ['guardian_phone' => '254712345678']]);

    $raw = (string) file_get_contents($path);
    expect($raw)
        ->not->toContain('0712345678')
        ->not->toContain('254712345678')
        ->not->toContain('abc123')
        ->toContain('failed');

    unlink($path);
});

it('includes the request id from the shared context', function (): void {
    [$logger, $path] = tappedLogger();
    Context::add('request_id', 'req-abcdef123456');

    $logger->info('with context');

    expect(json_encode(logLines($path)[0]))->toContain('req-abcdef123456');

    unlink($path);
});

it('does not let context values bypass redaction', function (): void {
    [$logger, $path] = tappedLogger();
    Context::add('guardian_phone', '0712345678');

    $logger->info('with context');

    expect((string) file_get_contents($path))->not->toContain('0712345678');

    unlink($path);
});

it('adds a request id header to responses', function (): void {
    $this->get('/')->assertHeader('X-Request-Id');
});

it('echoes a well-formed incoming request id and replaces a malformed one', function (): void {
    $this->withHeader('X-Request-Id', 'abc-12345678')->get('/')->assertHeader('X-Request-Id', 'abc-12345678');

    $replaced = $this->withHeader('X-Request-Id', "bad id\r\n<script>")->get('/')->headers->get('X-Request-Id');
    expect($replaced)->toMatch('/^[0-9A-Z]{26}$/');
});
