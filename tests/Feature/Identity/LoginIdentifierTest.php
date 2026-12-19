<?php

declare(strict_types=1);

use App\Domain\Identity\Support\LoginIdentifier;

it('parses an email, lowercased and trimmed', function (): void {
    $id = LoginIdentifier::parse('  Jane.Doe@Example.CO.KE ');

    expect($id->kind)->toBe('email')->and($id->value)->toBe('jane.doe@example.co.ke')->and($id->isPhone())->toBeFalse();
});

it('parses a phone into E.164', function (): void {
    $id = LoginIdentifier::parse('0712 345 678');

    expect($id->kind)->toBe('phone')->and($id->value)->toBe('+254712345678')->and($id->isPhone())->toBeTrue();
});

it('rejects input that is neither', function (string $input): void {
    expect(LoginIdentifier::parse($input))->toBeNull();
})->with(['', 'plainname', 'a@', '12345', '+14155552671', str_repeat('a', 300).'@x.co']);

it('gives the same key for the same account however it was typed, and never the raw value', function (): void {
    $a = LoginIdentifier::parse('0712345678')->hash();
    $b = LoginIdentifier::parse('+254712345678')->hash();
    $c = LoginIdentifier::parse('0712345679')->hash();

    expect($a)->toBe($b)->and($a)->not->toBe($c)->and($a)->not->toContain('712345678')->and($a)->toHaveLength(64);
});
