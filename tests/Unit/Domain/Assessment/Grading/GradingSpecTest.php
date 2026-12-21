<?php

declare(strict_types=1);

use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Grading\Ranker;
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

/**
 * @param  array<mixed>  $fixture
 * @param  array<mixed>  $case
 * @return array<mixed>
 */
function fixtureScheme(array $fixture, array $case): array
{
    $base = isset($fixture['schemeFile'])
        ? json_decode((string) file_get_contents(gradingSpecPath('schemes/'.$fixture['schemeFile'])), true, flags: JSON_THROW_ON_ERROR)
        : $fixture[$fixture['kind'] === 'validate' ? 'base' : 'scheme'] ?? [];

    return array_replace($base, $case['overrides'] ?? []);
}

describe('golden fixtures', function (): void {
    foreach (gradingFixtures() as $file => $fixture) {
        foreach ($fixture['cases'] as $case) {
            it("{$file}: {$case['name']}", function () use ($fixture, $case): void {
                $scheme = fixtureScheme($fixture, $case);
                $evaluator = new GradingEvaluator;

                $actual = match ($fixture['kind']) {
                    'evaluate' => $evaluator->evaluate($scheme, $case['input']['score']),
                    'out_of' => $evaluator->outOf($scheme, $case['input']['score'], $case['input']['outOf']),
                    'level' => $evaluator->level($scheme, $case['input']['level']),
                    'aggregate' => $evaluator->aggregate($scheme, $case['input']['scores']),
                    'weighted' => $evaluator->weighted($scheme, $case['input']['components']),
                    'papers' => $evaluator->papers($scheme, $case['input']['method'], $case['input']['papers']),
                    'mean_grade' => $evaluator->meanGrade($scheme, $case['input']['subjects']),
                    'rank' => (new Ranker)->positions($case['input']['entries']),
                    'validate' => (new SchemeValidator)->validate($scheme),
                };

                expect($actual)->toBe($case['expected'] ?? $case['expectedErrors']);
            });
        }
    }
});

describe('scheme templates', function (): void {
    it('are valid, and say what is still unverified', function (string $file): void {
        $scheme = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

        expect((new SchemeValidator)->validate($scheme))->toBe([])
            ->and(schemaIsSatisfiedBy($scheme))->toBeTrue()
            ->and($scheme['id'])->toBe(basename($file, '.json'))
            ->and($scheme['status'])->toBeIn(['stub', 'draft'])
            ->and($scheme['verify'])->not->toBeEmpty();
    })->with(fn (): array => glob(gradingSpecPath('schemes/*.json')) ?: []);
});

describe('properties of any valid scheme', function (): void {
    it('puts every mark in exactly one band, never a lower one for a higher mark, the same every time', function (int $seed): void {
        mt_srand($seed);
        $cuts = [0, 101];
        while (count($cuts) < mt_rand(3, 9)) {
            $cuts = array_values(array_unique([...$cuts, mt_rand(1, 100)]));
        }
        sort($cuts);
        $bands = [];
        foreach (array_slice($cuts, 0, -1) as $i => $from) {
            $bands[] = ['code' => "B{$i}", 'label' => "Band {$i}", 'min' => (string) $from, 'max' => (string) ($cuts[$i + 1] - 1), 'points' => (string) ($i + 1)];
        }
        $scheme = [
            'scale' => ['type' => 'marks', 'min' => '0', 'max' => '100'],
            'rounding' => ['mode' => ['half_up', 'half_even', 'down', 'up'][$seed % 4], 'decimals' => 0],
            'bands' => $bands,
        ];
        expect((new SchemeValidator)->validate($scheme))->toBe([]);

        $previous = 0;
        for ($tenths = 0; $tenths <= 1000; $tenths += 7) {
            $mark = intdiv($tenths, 10).'.'.($tenths % 10);
            $result = (new GradingEvaluator)->evaluate($scheme, $mark);

            expect($result['status'])->toBe('graded', "mark {$mark}")
                ->and((int) $result['points'])->toBeGreaterThanOrEqual($previous)
                ->and((new GradingEvaluator)->evaluate($scheme, $mark))->toBe($result);
            $previous = (int) $result['points'];
        }
    })->with(range(1, 12));
});

describe('the JSON schema and the PHP structure checks agree', function (): void {
    // JSON Schema cannot compare two decimal strings (scale min above max), so PHP is stricter.
    // The safe direction must hold: anything the schema rejects, PHP rejects as invalid_structure.
    it('never lets PHP accept a scheme the JSON schema rejects', function (): void {
        foreach (gradingFixtures() as $file => $fixture) {
            foreach ($fixture['kind'] === 'rank' ? [] : $fixture['cases'] as $case) {
                $scheme = fixtureScheme($fixture, $case);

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

    it('rounds a value by itself', function (): void {
        expect(ScaledDecimal::round(74_500_000, 'half_up', 0))->toBe(75_000_000)
            ->and(ScaledDecimal::round(74_500_000, 'half_even', 0))->toBe(74_000_000);
    });

    it('rejects an unknown rounding mode and bad precision', function (): void {
        expect(fn () => ScaledDecimal::round(1, 'banker', 0))->toThrow(InvalidArgumentException::class)
            ->and(fn () => ScaledDecimal::step(7))->toThrow(InvalidArgumentException::class);
    });
});
