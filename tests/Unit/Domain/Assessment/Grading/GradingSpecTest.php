<?php

declare(strict_types=1);

use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Grading\SchemeValidator;
use Opis\JsonSchema\Validator;

function gradingSpecPath(string $path): string
{
    return dirname(__DIR__, 5).'/grading-spec/'.$path;
}

/**
 * @return array<string, array<mixed>>
 */
function gradingFixtures(): array
{
    $files = glob(gradingSpecPath('fixtures/*.json')) ?: [];
    $fixtures = [];

    foreach ($files as $file) {
        $fixtures[basename($file)] = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    return $fixtures;
}

function schemaIsSatisfiedBy(mixed $scheme): bool
{
    $schema = json_decode((string) file_get_contents(gradingSpecPath('schema.json')), flags: JSON_THROW_ON_ERROR);
    $data = json_decode(json_encode($scheme, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);

    return (new Validator)->validate($data, $schema)->isValid();
}

it('finds the shared golden fixtures', function (): void {
    expect(array_keys(gradingFixtures()))->toContain('band-lookup.json', 'rounding.json', 'scheme-validation.json');
});

describe('golden fixtures', function (): void {
    foreach (gradingFixtures() as $file => $fixture) {
        foreach ($fixture['cases'] as $case) {
            if ($fixture['kind'] === 'evaluate') {
                it("{$file}: {$case['name']}", function () use ($fixture, $case): void {
                    $scheme = array_replace($fixture['scheme'], $case['overrides'] ?? []);

                    expect((new GradingEvaluator)->evaluate($scheme, $case['input']['score']))->toBe($case['expected']);
                });
            } else {
                it("{$file}: {$case['name']}", function () use ($fixture, $case): void {
                    $scheme = array_replace($fixture['base'], $case['overrides']);

                    expect((new SchemeValidator)->validate($scheme))->toBe($case['expectedErrors']);
                });
            }
        }
    }
});

describe('the JSON schema and the PHP structure checks agree', function (): void {
    // JSON Schema cannot compare two decimal strings (scale min above max), so PHP is stricter.
    // The safe direction must hold: anything the schema rejects, PHP rejects as invalid_structure.
    it('never lets PHP accept a scheme the JSON schema rejects', function (): void {
        foreach (gradingFixtures() as $file => $fixture) {
            foreach ($fixture['cases'] as $case) {
                $scheme = $fixture['kind'] === 'evaluate'
                    ? array_replace($fixture['scheme'], $case['overrides'] ?? [])
                    : array_replace($fixture['base'], $case['overrides']);

                $structurallyValid = ! in_array('invalid_structure', (new SchemeValidator)->validate($scheme), true);

                if (! schemaIsSatisfiedBy($scheme)) {
                    expect($structurallyValid)->toBeFalse("{$file}: {$case['name']}");
                }
            }
        }
    });
});

describe('ScaledDecimal', function (): void {
    it('parses exact decimals and rejects everything else', function (): void {
        expect(ScaledDecimal::parse('74.5'))->toBe(74_500_000)
            ->and(ScaledDecimal::parse('0'))->toBe(0)
            ->and(ScaledDecimal::parse('999999999.999999'))->toBe(999_999_999_999_999)
            ->and(ScaledDecimal::parse('1.'))->toBeNull()
            ->and(ScaledDecimal::parse('.5'))->toBeNull()
            ->and(ScaledDecimal::parse("5\n"))->toBeNull()
            ->and(ScaledDecimal::parse('1000000000'))->toBeNull()
            ->and(ScaledDecimal::parse(5))->toBeNull()
            ->and(ScaledDecimal::parse(5.5))->toBeNull();
    });

    it('formats with a fixed number of decimals', function (): void {
        expect(ScaledDecimal::format(70_000_000, 1))->toBe('70.0')
            ->and(ScaledDecimal::format(70_000_000, 0))->toBe('70')
            ->and(ScaledDecimal::format(5_050_000, 2))->toBe('5.05')
            ->and(ScaledDecimal::format(0, 3))->toBe('0.000');
    });

    it('rejects an unknown rounding mode and bad precision', function (): void {
        expect(fn () => ScaledDecimal::round(1, 'banker', 0))->toThrow(InvalidArgumentException::class)
            ->and(fn () => ScaledDecimal::step(7))->toThrow(InvalidArgumentException::class);
    });
});
