<?php

declare(strict_types=1);

use App\Support\Phone\PhoneNumber;

it('normalises every accepted Kenyan format to E.164', function (string $input, string $expected): void {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    ['0712345678', '+254712345678'],
    ['0112345678', '+254112345678'],
    ['254712345678', '+254712345678'],
    ['+254712345678', '+254712345678'],
    ['712345678', '+254712345678'],
    ['+254 712 345 678', '+254712345678'],
    ['0712-345-678', '+254712345678'],
    ['+254700000042', '+254700000042'],
]);

it('rejects anything that is not a valid Kenyan number', function (string $input): void {
    expect(PhoneNumber::normalize($input))->toBeNull();
})->with(['', '   ', 'abc', '12345', '07123456789', '+14155552671', '+442071838750', str_repeat('7', 30)]);

it('tells a phone from an email', function (): void {
    expect(PhoneNumber::looksLikePhone('0712345678'))->toBeTrue()
        ->and(PhoneNumber::looksLikePhone('+254 712 345 678'))->toBeTrue()
        ->and(PhoneNumber::looksLikePhone('a@b.co'))->toBeFalse()
        ->and(PhoneNumber::looksLikePhone('jane'))->toBeFalse();
});
