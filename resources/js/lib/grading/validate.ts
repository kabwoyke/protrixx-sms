import { FACTOR, parse, step, type RoundingMode } from './decimal';

const ROUNDING_MODES: readonly string[] = ['half_up', 'half_even', 'down', 'up'];
const AGGREGATIONS: readonly unknown[] = ['none', 'mean', 'best_n'];

const ROLES: readonly unknown[] = ['mathematics', 'english', 'kiswahili', 'science', 'humanity', 'technical', 'other'];

/** Widest scale whose marks can be combined without leaving exact arithmetic. */
const MAX_COMBINABLE = 1000 * FACTOR;

interface ParsedBand {
    code: string;
    min: number;
    max: number;
    points: number;
}

interface ParsedScheme {
    scaleMin: number;
    scaleMax: number;
    mode: RoundingMode;
    decimals: number;
    bands: ParsedBand[];
}

type Json = Record<string, unknown>;

function isRecord(value: unknown): value is Json {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function nonEmptyString(value: unknown): value is string {
    return typeof value === 'string' && value !== '';
}

export function parseScheme(scheme: unknown): ParsedScheme | null {
    if (!isRecord(scheme) || !isRecord(scheme.scale) || !isRecord(scheme.rounding)) {
        return null;
    }

    const { scale, rounding } = scheme;
    const bands = scheme.bands;
    if (!Array.isArray(bands) || bands.length === 0) {
        return null;
    }

    const scaleMin = parse(scale.min);
    const scaleMax = parse(scale.max);
    const decimals = rounding.decimals;
    const mode = rounding.mode;

    if (
        scale.type !== 'marks' ||
        scaleMin === null ||
        scaleMax === null ||
        scaleMin > scaleMax ||
        typeof mode !== 'string' ||
        !ROUNDING_MODES.includes(mode) ||
        typeof decimals !== 'number' ||
        !Number.isInteger(decimals) ||
        decimals < 0 ||
        decimals > 3
    ) {
        return null;
    }

    const parsed: ParsedBand[] = [];
    for (const band of bands) {
        if (!isRecord(band)) {
            return null;
        }

        const min = parse(band.min);
        const max = parse(band.max);
        const points = parse(band.points);

        if (!nonEmptyString(band.code) || !nonEmptyString(band.label) || min === null || max === null || points === null) {
            return null;
        }

        parsed.push({ code: band.code, min, max, points });
    }

    return { scaleMin, scaleMax, mode: mode as RoundingMode, decimals, bands: parsed };
}

function normalise(errors: string[]): string[] {
    return [...new Set(errors)].sort();
}

/** The optional aggregation and weighting. Null means they are not even the right shape. */
function combiningErrors(scheme: Json, scaleMax: number): string[] | null {
    const errors: string[] = [];
    let combines = false;

    const aggregation = scheme.aggregation;
    if (aggregation !== undefined && aggregation !== null) {
        if (!isRecord(aggregation) || !AGGREGATIONS.includes(aggregation.type)) {
            return null;
        }
        const n = aggregation.n;
        if (aggregation.type === 'best_n' && (typeof n !== 'number' || !Number.isInteger(n) || n < 1)) {
            return null;
        }
        combines = aggregation.type !== 'none';
    }

    const weighting = scheme.weighting;
    if (weighting !== undefined && weighting !== null) {
        if (!Array.isArray(weighting) || weighting.length === 0) {
            return null;
        }

        const names = new Set<string>();
        let total = 0;
        for (const part of weighting) {
            const name: unknown = isRecord(part) ? part.component : null;
            const percent = isRecord(part) ? parse(part.percent) : null;
            if (!nonEmptyString(name) || percent === null || percent === 0) {
                return null;
            }
            if (names.has(name)) {
                errors.push('duplicate_component');
            }
            names.add(name);
            total += percent;
        }

        if (errors.length === 0 && total !== 100 * FACTOR) {
            errors.push('weighting_sum');
        }
        combines = true;
    }

    return combines && scaleMax > MAX_COMBINABLE ? null : errors;
}

/** The optional mean grade rule. Null means it is not even the right shape. */
function meanGradeErrors(scheme: Json, points: number[]): string[] | null {
    if (!Object.hasOwn(scheme, 'mean_grade')) {
        return [];
    }

    const rule = scheme.mean_grade;
    if (!isRecord(rule)) {
        return null;
    }
    const { compulsory, others, rounding } = rule;
    if (
        !Array.isArray(compulsory) ||
        typeof others !== 'number' ||
        !Number.isInteger(others) ||
        others < 0 ||
        others > 20 ||
        typeof rounding !== 'string' ||
        !ROUNDING_MODES.includes(rounding)
    ) {
        return null;
    }

    const asked: unknown[] = [];
    for (const slot of compulsory) {
        const roles: unknown = isRecord(slot) ? slot.any_of : null;
        if (!Array.isArray(roles) || roles.length === 0 || roles.some((role) => !ROLES.includes(role))) {
            return null;
        }
        asked.push(...(roles as unknown[]));
    }

    if (compulsory.length === 0 && others === 0) {
        return null;
    }

    const errors = asked.length === new Set(asked).size ? [] : ['duplicate_role'];
    const sorted = [...points].sort((a, b) => a - b);
    sorted.forEach((value, index) => {
        if (value % FACTOR !== 0 || (index > 0 && value !== (sorted[index - 1] ?? 0) + FACTOR)) {
            errors.push('mean_grade_points');
        }
    });

    return errors;
}

/** Returns sorted, unique error codes; empty when the scheme is valid. Mirrors SchemeValidator.php. */
export function validateScheme(scheme: unknown): string[] {
    const parsed = parseScheme(scheme);
    if (parsed === null) {
        return ['invalid_structure'];
    }

    const combined = combiningErrors(scheme as Json, parsed.scaleMax);
    const meanGrade = meanGradeErrors(
        scheme as Json,
        parsed.bands.map((band) => band.points),
    );
    if (combined === null || meanGrade === null) {
        return ['invalid_structure'];
    }
    const combining = [...combined, ...meanGrade];

    const unit = step(parsed.decimals);
    const local: string[] = [];
    const seen = new Set<string>();

    for (const band of parsed.bands) {
        if (band.min > band.max) {
            local.push('invalid_band');
        }
        if (band.min % unit !== 0 || band.max % unit !== 0) {
            local.push('bound_precision');
        }
        if (seen.has(band.code)) {
            local.push('duplicate_band_code');
        }
        seen.add(band.code);
    }

    if (local.length > 0) {
        return normalise([...local, ...combining]);
    }

    const bands = [...parsed.bands].sort((a, b) => a.min - b.min);
    const errors: string[] = [];

    let previous: ParsedBand | undefined;
    for (const band of bands) {
        if (previous !== undefined) {
            if (band.min <= previous.max) {
                errors.push('bands_overlap');
            } else if (band.min > previous.max + unit) {
                errors.push('bands_gap');
            }

            if (band.points < previous.points) {
                errors.push('points_not_monotonic');
            }
        }
        previous = band;
    }

    const lowest = bands[0]?.min ?? parsed.scaleMin;
    const highest = previous?.max ?? parsed.scaleMax;

    if (lowest > parsed.scaleMin || highest < parsed.scaleMax) {
        errors.push('scale_not_covered');
    }
    if (lowest < parsed.scaleMin || highest > parsed.scaleMax) {
        errors.push('bands_outside_scale');
    }

    return normalise([...errors, ...combining]);
}
