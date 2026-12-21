import Ajv2020 from 'ajv/dist/2020';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { aggregate, evaluate, level, outOf, papers, validateScheme, weighted } from '../../resources/js/lib/grading';
import { format, parse, round, step } from '../../resources/js/lib/grading/decimal';

const specDir = join(__dirname, '..', '..', 'grading-spec');
const fixtureDir = join(specDir, 'fixtures');

interface Case {
    name: string;
    overrides?: Record<string, unknown>;
    input?: { score?: unknown; level?: unknown; scores?: unknown[]; components?: Record<string, unknown>; outOf?: unknown; method?: unknown; papers?: Parameters<typeof papers>[2] };
    expected?: unknown;
    expectedErrors?: string[];
}

interface Fixture {
    kind: 'evaluate' | 'validate' | 'level' | 'aggregate' | 'weighted' | 'out_of' | 'papers' | 'mean_grade' | 'rank';
    schemeFile?: string;
    scheme?: Record<string, unknown>;
    base?: Record<string, unknown>;
    cases: Case[];
}

// A device never works out a mean grade or a position, so those are the server's alone.
const SERVER_ONLY: readonly string[] = ['mean_grade', 'rank'];

const fixtures: Record<string, Fixture> = {};
for (const file of readdirSync(fixtureDir).filter((name) => name.endsWith('.json'))) {
    const fixture = JSON.parse(readFileSync(join(fixtureDir, file), 'utf8')) as Fixture;
    if (!SERVER_ONLY.includes(fixture.kind)) {
        fixtures[file] = fixture;
    }
}

const schemaValidator = new Ajv2020({ strict: true }).compile(
    JSON.parse(readFileSync(join(specDir, 'schema.json'), 'utf8')),
);

function schemeFor(fixture: Fixture, testCase: Case): Record<string, unknown> {
    const base = fixture.schemeFile
        ? (JSON.parse(readFileSync(join(specDir, 'schemes', fixture.schemeFile), 'utf8')) as Record<string, unknown>)
        : fixture.kind === 'validate'
          ? fixture.base
          : fixture.scheme;

    return { ...base, ...(testCase.overrides ?? {}) };
}

describe('golden fixtures (shared with PHP)', () => {
    it('finds the shared fixtures', () => {
        expect(Object.keys(fixtures)).toEqual(expect.arrayContaining(['band-lookup.json', 'rounding.json', 'scheme-validation.json']));
    });

    for (const [file, fixture] of Object.entries(fixtures)) {
        for (const testCase of fixture.cases) {
            it(`${file}: ${testCase.name}`, () => {
                const scheme = schemeFor(fixture, testCase);

                const input = testCase.input ?? {};
                const actual = {
                    evaluate: () => evaluate(scheme, input.score),
                    out_of: () => outOf(scheme, input.score, input.outOf),
                    level: () => level(scheme, input.level),
                    aggregate: () => aggregate(scheme, input.scores ?? []),
                    weighted: () => weighted(scheme, input.components ?? {}),
                    papers: () => papers(scheme, input.method, input.papers ?? []),
                    validate: () => validateScheme(scheme),
                }[fixture.kind as Exclude<Fixture['kind'], 'mean_grade' | 'rank'>]();

                expect(actual).toStrictEqual(testCase.expected ?? testCase.expectedErrors);
            });
        }
    }
});

describe('the JSON schema and the TypeScript structure checks agree', () => {
    // JSON Schema cannot compare two decimal strings, so the code is stricter. The safe direction
    // must hold: anything the schema rejects, the evaluator rejects as invalid_structure.
    it('never lets the evaluator accept a scheme the JSON schema rejects', () => {
        for (const [file, fixture] of Object.entries(fixtures)) {
            for (const testCase of fixture.cases) {
                const scheme = schemeFor(fixture, testCase);

                if (!schemaValidator(scheme)) {
                    expect(validateScheme(scheme), `${file}: ${testCase.name}`).toEqual(['invalid_structure']);
                }
            }
        }
    });
});

describe('decimal helpers', () => {
    it('parses exact decimals and rejects everything else', () => {
        expect(parse('74.5')).toBe(74_500_000);
        expect(parse('999999999.999999')).toBe(999_999_999_999_999);
        expect(parse('1.')).toBeNull();
        expect(parse('.5')).toBeNull();
        expect(parse('5\n')).toBeNull();
        expect(parse('1000000000')).toBeNull();
        expect(parse(5)).toBeNull();
    });

    it('formats with a fixed number of decimals', () => {
        expect(format(70_000_000, 1)).toBe('70.0');
        expect(format(70_000_000, 0)).toBe('70');
        expect(format(5_050_000, 2)).toBe('5.05');
        expect(format(0, 3)).toBe('0.000');
    });

    it('rejects an unknown rounding mode and bad precision', () => {
        expect(() => round(1, 'banker' as never, 0)).toThrow(RangeError);
        expect(() => step(7)).toThrow(RangeError);
    });
});

describe('properties of any valid scheme', () => {
    it('never gives a higher mark a lower band', () => {
        for (const file of ['cbc-4-level.json', 'cbc-8-level-kjsea.json']) {
            const scheme: unknown = JSON.parse(readFileSync(join(specDir, 'schemes', file), 'utf8'));
            let previous = 0;
            for (let tenths = 0; tenths <= 1000; tenths += 1) {
                const result = evaluate(scheme, `${Math.floor(tenths / 10)}.${tenths % 10}`);
                expect(result.status).toBe('graded');
                const points = result.status === 'graded' ? Number(result.points) : 0;
                expect(points).toBeGreaterThanOrEqual(previous);
                previous = points;
            }
        }
    });
});
