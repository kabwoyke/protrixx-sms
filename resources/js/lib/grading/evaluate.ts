import { FACTOR, format, parse, roundRatio } from './decimal';
import { parseScheme, validateScheme } from './validate';

export type GradingError = { status: 'error'; code: string };
export type Graded = { status: 'graded'; band: string; points: string; rounded: string };
export type GradingResult = Graded | { status: 'absent' } | GradingError;
export type LevelResult = { status: 'graded'; band: string; points: string } | { status: 'absent' } | GradingError;
export type AggregateResult = GradingResult | { status: 'incomplete' };
export type WeightedResult = Graded | { status: 'incomplete'; missing: string[] } | GradingError;

interface Scheme {
    scale: { min: string; max: string };
    bands: { code: string; min: string; max: string; points: string }[];
    aggregation?: { type: 'none' | 'mean' | 'best_n'; n?: number } | null;
    weighting?: { component: string; percent: string }[] | null;
}

/**
 * Advisory grading for offline previews. The server always recomputes; if this ever disagrees with
 * GradingEvaluator.php, the PHP result is right. A missing mark is never zero.
 */
export function evaluate(scheme: unknown, score: unknown): GradingResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    if (score === null) {
        return { status: 'absent' };
    }

    const scaled = parse(score);

    return scaled === null ? error('invalid_score') : grade(scheme, BigInt(scaled), 1n);
}

/** A mark out of a whole-number total, moved onto the scheme's scale. */
export function outOf(scheme: unknown, score: unknown, total: unknown): GradingResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    const min = BigInt(parse((scheme as Scheme).scale.min) ?? 0);
    const max = BigInt(parse((scheme as Scheme).scale.max) ?? 0);
    if (max > BigInt(1000 * FACTOR)) {
        return error('invalid_scheme');
    }

    if (typeof total !== 'number' || !Number.isInteger(total) || total < 1 || total > 1000) {
        return error('invalid_total');
    }

    if (score === null) {
        return { status: 'absent' };
    }

    const scaled = parse(score);
    if (scaled === null) {
        return error('invalid_score');
    }

    if (scaled > total * FACTOR) {
        return error('out_of_range');
    }

    const divisor = BigInt(total) * BigInt(FACTOR);

    return grade(scheme, min * divisor + BigInt(scaled) * (max - min), divisor);
}

/** A level recorded directly, with no mark behind it. */
export function level(scheme: unknown, code: unknown): LevelResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    if (code === null) {
        return { status: 'absent' };
    }

    const band = (scheme as Scheme).bands.find((each) => each.code === code);

    return band === undefined ? error('unknown_band') : { status: 'graded', band: band.code, points: band.points };
}

/** Several marks of one subject, combined as the scheme's aggregation says. */
export function aggregate(scheme: unknown, scores: unknown[]): AggregateResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    const aggregation = (scheme as Scheme).aggregation;
    if (!aggregation || aggregation.type === 'none') {
        return error('no_aggregation');
    }

    let present: number[] = [];
    for (const score of scores) {
        if (score === null) {
            continue;
        }
        const scaled = inScale(scheme as Scheme, score);
        if (typeof scaled !== 'number') {
            return scaled;
        }
        present.push(scaled);
    }

    if (present.length === 0) {
        return { status: 'absent' };
    }

    if (aggregation.type === 'best_n') {
        const n = aggregation.n ?? 1;
        if (present.length < n) {
            return { status: 'incomplete' };
        }
        present = [...present].sort((a, b) => b - a).slice(0, n);
    }

    const total = present.reduce((sum, value) => sum + BigInt(value), 0n);

    return grade(scheme, total, BigInt(present.length));
}

/** Named components combined by the scheme's percentages. */
export function weighted(scheme: unknown, scores: Record<string, unknown>): WeightedResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    const weighting = (scheme as Scheme).weighting;
    if (!weighting) {
        return error('no_weighting');
    }

    const known = new Set(weighting.map((part) => part.component));
    if (Object.keys(scores).some((name) => !known.has(name))) {
        return error('unknown_component');
    }

    const missing: string[] = [];
    let total = 0n;
    for (const part of weighting) {
        const score = Object.hasOwn(scores, part.component) ? scores[part.component] : null;
        if (score === null || score === undefined) {
            missing.push(part.component);
            continue;
        }
        const scaled = inScale(scheme as Scheme, score);
        if (typeof scaled !== 'number') {
            return scaled;
        }
        total += BigInt(scaled) * BigInt(parse(part.percent) ?? 0);
    }

    if (missing.length > 0) {
        return { status: 'incomplete', missing: missing.sort() };
    }

    return grade(scheme, total, BigInt(100 * FACTOR));
}

export type PapersResult = Graded | { status: 'exempt' } | { status: 'incomplete' } | GradingError;

export interface Paper {
    score: unknown;
    outOf: unknown;
    weight?: unknown;
    exempt?: boolean;
}

/** The most papers one subject score can be built from. */
const MAX_PARTS = 6;

/** Several papers made into one subject score. Mirrors GradingEvaluator::papers. */
export function papers(scheme: unknown, method: unknown, parts: Paper[]): PapersResult {
    if (!isValid(scheme)) {
        return error('invalid_scheme');
    }

    const min = BigInt(parse((scheme as Scheme).scale.min) ?? 0);
    const max = BigInt(parse((scheme as Scheme).scale.max) ?? 0);
    if (max > BigInt(1000 * FACTOR)) {
        return error('invalid_scheme');
    }

    if (method !== 'sum' && method !== 'weighted') {
        return error('invalid_method');
    }

    if (parts.length === 0 || parts.length > MAX_PARTS) {
        return error('invalid_papers');
    }

    let weights = 0;
    for (const paper of parts) {
        const total = paper.outOf;
        if (typeof total !== 'number' || !Number.isInteger(total) || total < 1 || total > 1000) {
            return error('invalid_total');
        }
        if (method === 'weighted') {
            const weight = parse(paper.weight);
            if (weight === null || weight === 0 || weight > 100 * FACTOR) {
                return error('invalid_papers');
            }
            weights += weight;
        }
    }

    if (method === 'weighted' && weights !== 100 * FACTOR) {
        return error('invalid_papers');
    }

    const sat: { score: bigint; outOf: bigint; weight: bigint }[] = [];
    let counted = 0;
    let missing = false;
    for (const paper of parts) {
        if (paper.exempt === true) {
            continue;
        }
        counted += 1;
        if (paper.score === null) {
            missing = true;
            continue;
        }
        const score = parse(paper.score);
        if (score === null) {
            return error('invalid_score');
        }
        const total = paper.outOf as number;
        if (score > total * FACTOR) {
            return error('out_of_range');
        }
        const weight = method === 'weighted' ? (parse(paper.weight) ?? 0) : 0;
        sat.push({ score: BigInt(score), outOf: BigInt(total), weight: BigInt(weight) });
    }

    if (counted === 0) {
        return { status: 'exempt' };
    }
    if (missing) {
        return { status: 'incomplete' };
    }

    let numerator = 0n;
    let denominator = 1n;
    if (method === 'sum') {
        numerator = sat.reduce((sum, paper) => sum + paper.score, 0n);
        denominator = sat.reduce((sum, paper) => sum + paper.outOf, 0n) * BigInt(FACTOR);
    } else {
        for (const paper of sat) {
            numerator = numerator * paper.outOf + paper.score * paper.weight * denominator;
            denominator *= paper.outOf;
        }
        denominator *= BigInt(FACTOR) * sat.reduce((sum, paper) => sum + paper.weight, 0n);
    }

    return grade(scheme, min * denominator + numerator * (max - min), denominator);
}

function isValid(scheme: unknown): boolean {
    return validateScheme(scheme).length === 0;
}

function error(code: string): GradingError {
    return { status: 'error', code };
}

function inScale(scheme: Scheme, score: unknown): number | GradingError {
    const scaled = parse(score);
    if (scaled === null) {
        return error('invalid_score');
    }

    return scaled < (parse(scheme.scale.min) ?? 0) || scaled > (parse(scheme.scale.max) ?? 0) ? error('out_of_range') : scaled;
}

/** Rounds numerator / denominator once and finds its band. */
function grade(scheme: unknown, numerator: bigint, denominator: bigint): Graded | GradingError {
    const parsed = parseScheme(scheme);
    if (parsed === null) {
        return error('invalid_scheme');
    }

    const rounded = roundRatio(numerator, denominator, parsed.mode, parsed.decimals);
    if (rounded < parsed.scaleMin || rounded > parsed.scaleMax) {
        return error('out_of_range');
    }

    const index = parsed.bands.findIndex((band) => rounded >= band.min && rounded <= band.max);
    const raw = (scheme as Scheme).bands[index];

    return raw === undefined
        ? error('invalid_scheme')
        : { status: 'graded', band: raw.code, points: raw.points, rounded: format(rounded, parsed.decimals) };
}
