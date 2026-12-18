import { parse, step, type RoundingMode } from './decimal';

const ROUNDING_MODES: readonly string[] = ['half_up', 'half_even', 'down', 'up'];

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

/** Returns sorted, unique error codes; empty when the scheme is valid. Mirrors SchemeValidator.php. */
export function validateScheme(scheme: unknown): string[] {
    const parsed = parseScheme(scheme);
    if (parsed === null) {
        return ['invalid_structure'];
    }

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
        return normalise(local);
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

    return normalise(errors);
}
