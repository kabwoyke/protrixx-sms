<?php

declare(strict_types=1);

use App\Support\Logging\RedactSensitiveData;
use Monolog\Level;
use Monolog\LogRecord;

function record(string $message, array $context = [], array $extra = []): LogRecord
{
    return new LogRecord(new DateTimeImmutable, 'test', Level::Info, $message, $context, $extra);
}

$mask = RedactSensitiveData::MASK;

it('masks Kenyan phone numbers in every common format', function (string $phone): void {
    $out = (new RedactSensitiveData)(record("Sent to {$phone} now"));

    expect($out->message)->toBe('Sent to '.RedactSensitiveData::MASK.' now');
})->with(['+254712345678', '254712345678', '0712345678', '0112345678', '+254 712 345 678', '0712-345-678']);

it('keeps numbers that are not phone numbers', function (): void {
    $out = (new RedactSensitiveData)(record('Invoice 20260001 total 15000 for term 3'));

    expect($out->message)->toBe('Invoice 20260001 total 15000 for term 3');
});

it('masks emails, bearer tokens and Sanctum tokens in messages', function (): void {
    $out = (new RedactSensitiveData)(record('mail a.parent@example.co.ke Authorization: Bearer abc.def-123_XYZ token 12|AbCdEfGhIjKlMnOpQrStUvWxYz012345'));

    expect($out->message)
        ->not->toContain('a.parent@example')
        ->not->toContain('abc.def')
        ->not->toContain('AbCdEfGh');
});

it('masks sensitive keys in context and extra, however they are cased', function (): void {
    $out = (new RedactSensitiveData)(record('x', [
        'password' => 'hunter2',
        'Api-Token' => 'abc',
        'guardian_phone' => '0712345678',
        'MSISDN' => '254712345678',
        'FirstName' => 'Wanjiku',
        'date_of_birth' => '2012-03-04',
        'otp' => '123456',
        'safe' => 'visible',
        'shipping' => 'visible',
    ], ['mpesa_BillRefNumber' => 'ADM-0001']));

    expect($out->context)->toMatchArray([
        'password' => RedactSensitiveData::MASK,
        'Api-Token' => RedactSensitiveData::MASK,
        'guardian_phone' => RedactSensitiveData::MASK,
        'MSISDN' => RedactSensitiveData::MASK,
        'FirstName' => RedactSensitiveData::MASK,
        'date_of_birth' => RedactSensitiveData::MASK,
        'otp' => RedactSensitiveData::MASK,
        'safe' => 'visible',
        'shipping' => 'visible',
    ]);
    expect($out->extra['mpesa_BillRefNumber'])->toBe(RedactSensitiveData::MASK);
});

it('redacts nested arrays and stops at a depth limit', function (): void {
    $deep = ['a' => ['b' => ['c' => ['d' => ['e' => ['f' => ['password' => 'x', 'ok' => 1]]]]]]];
    $out = (new RedactSensitiveData)(record('x', ['user' => ['contact' => ['phone' => '0712345678']], 'deep' => $deep]));

    expect($out->context['user']['contact']['phone'])->toBe(RedactSensitiveData::MASK);
    expect(json_encode($out->context['deep']))->not->toContain('"password":"x"');
});

it('never serialises arbitrary objects', function (): void {
    $object = new class
    {
        public string $secretThing = 'learner Wanjiku 0712345678';
    };

    $out = (new RedactSensitiveData)(record('x', ['model' => $object]));

    expect($out->context['model'])->toStartWith('[object ')
        ->and(json_encode($out->context))->not->toContain('Wanjiku');
});

it('redacts exception messages but keeps their class and location', function (): void {
    $exception = new RuntimeException('SQLSTATE: insert into guardians (phone) values (0712345678)', 7, new LogicException('previous 254712345678'));

    $out = (new RedactSensitiveData)(record('failed', ['exception' => $exception]));
    $described = $out->context['exception'];

    expect($described['class'])->toBe(RuntimeException::class)
        ->and($described['line'])->toBeInt()
        ->and($described['message'])->not->toContain('0712345678')
        ->and($described['previous']['message'])->not->toContain('254712345678')
        ->and($described['previous']['class'])->toBe(LogicException::class);
});

it('leaves scalars and nulls intact', function (): void {
    $out = (new RedactSensitiveData)(record('x', ['count' => 3, 'ratio' => 0.5, 'flag' => true, 'none' => null]));

    expect($out->context)->toBe(['count' => 3, 'ratio' => 0.5, 'flag' => true, 'none' => null]);
});
