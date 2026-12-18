import { format, parse, round } from './decimal';
import { parseScheme, validateScheme } from './validate';

export type GradingResult =
    | { status: 'graded'; band: string; points: string; rounded: string }
    | { status: 'absent' }
    | { status: 'error'; code: 'invalid_scheme' | 'invalid_score' | 'out_of_range' };

interface RawBand {
    code: string;
    min: string;
    max: string;
    points: string;
}

/**
 * Advisory band evaluator for offline previews. The server always recomputes; if this ever
 * disagrees with GradingEvaluator.php, the PHP result is right.
 */
export function evaluate(scheme: unknown, score: unknown): GradingResult {
    const parsed = validateScheme(scheme).length === 0 ? parseScheme(scheme) : null;
    if (parsed === null) {
        return { status: 'error', code: 'invalid_scheme' };
    }

    if (score === null) {
        return { status: 'absent' };
    }

    const scaled = parse(score);
    if (scaled === null) {
        return { status: 'error', code: 'invalid_score' };
    }

    const rounded = round(scaled, parsed.mode, parsed.decimals);
    if (rounded < parsed.scaleMin || rounded > parsed.scaleMax) {
        return { status: 'error', code: 'out_of_range' };
    }

    const rawBands = (scheme as { bands: RawBand[] }).bands;
    const index = parsed.bands.findIndex((band) => rounded >= band.min && rounded <= band.max);
    const band = parsed.bands[index];
    const raw = rawBands[index];
    if (band === undefined || raw === undefined) {
        return { status: 'error', code: 'invalid_scheme' };
    }

    return {
        status: 'graded',
        band: band.code,
        points: raw.points,
        rounded: format(rounded, parsed.decimals),
    };
}
