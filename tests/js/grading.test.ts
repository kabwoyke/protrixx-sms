import Ajv2020 from 'ajv/dist/2020';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { evaluate, validateScheme } from '../../resources/js/lib/grading';
import { format, parse, round, step } from '../../resources/js/lib/grading/decimal';

const specDir = join(__dirname, '..', '..', 'grading-spec');
const fixtureDir = join(specDir, 'fixtures');

interface Case {
    name: string;
    overrides?: Record<string, unknown>;
    input?: { score: unknown };
    expected?: unknown;
    expectedErrors?: string[];
}

interface Fixture {
    kind: 'evaluate' | 'validate';
    scheme?: Record<string, unknown>;
    base?: Record<string, unknown>;
    cases: Case[];
}

const fixtures: Record<string, Fixture> = {};
for (const file of readdirSync(fixtureDir).filter((name) => name.endsWith('.json'))) {
    fixtures[file] = JSON.parse(readFileSync(join(fixtureDir, file), 'utf8')) as Fixture;
}

const schemaValidator = new Ajv2020({ strict: true }).compile(
    JSON.parse(readFileSync(join(specDir, 'schema.json'), 'utf8')),
);

function schemeFor(fixture: Fixture, testCase: Case): Record<string, unknown> {
    return { ...(fixture.kind === 'evaluate' ? fixture.scheme : fixture.base), ...(testCase.overrides ?? {}) };
}

describe('golden fixtures (shared with PHP)', () => {
    it('finds the shared fixtures', () => {
        expect(Object.keys(fixtures)).toEqual(expect.arrayContaining(['band-lookup.json', 'rounding.json', 'scheme-validation.json']));
    });

    for (const [file, fixture] of Object.entries(fixtures)) {
        for (const testCase of fixture.cases) {
            it(`${file}: ${testCase.name}`, () => {
                const scheme = schemeFor(fixture, testCase);

                if (fixture.kind === 'evaluate') {
                    expect(evaluate(scheme, testCase.input?.score)).toEqual(testCase.expected);
                } else {
                    expect(validateScheme(scheme)).toEqual(testCase.expectedErrors);
                }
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
