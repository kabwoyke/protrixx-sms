/**
 * Exact decimal arithmetic for scores: integers scaled by 10^6, never binary floats.
 * Mirrors app/Domain/Assessment/Grading/ScaledDecimal.php. Advisory only: the server decides.
 * Largest value is 999999999.999999 * 10^6 < 2^53, so plain numbers stay exact.
 */
export const DIGITS = 6;
export const FACTOR = 1_000_000;

export type RoundingMode = 'half_up' | 'half_even' | 'down' | 'up';

const PATTERN = /^([0-9]{1,9})(?:\.([0-9]{1,6}))?$/;

export function parse(value: unknown): number | null {
    if (typeof value !== 'string') {
        return null;
    }

    const parts = PATTERN.exec(value);
    if (parts === null) {
        return null;
    }

    return Number(parts[1]) * FACTOR + Number((parts[2] ?? '').padEnd(DIGITS, '0'));
}

export function step(decimals: number): number {
    if (!Number.isInteger(decimals) || decimals < 0 || decimals > DIGITS) {
        throw new RangeError('Decimals must be between 0 and 6.');
    }

    return 10 ** (DIGITS - decimals);
}

export function round(scaled: number, mode: RoundingMode, decimals: number): number {
    return roundRatio(BigInt(scaled), 1n, mode, decimals);
}

/**
 * Round numerator / denominator (in scaled units) once, exactly. BigInt because a mark times a
 * weight can pass 2^53.
 */
export function roundRatio(numerator: bigint, denominator: bigint, mode: RoundingMode, decimals: number): number {
    const unit = BigInt(step(decimals));
    const divisor = unit * denominator;
    const quotient = numerator / divisor;
    const remainder = numerator % divisor;
    const twice = remainder * 2n;

    let roundUp: boolean;
    switch (mode) {
        case 'half_up':
            roundUp = twice >= divisor;
            break;
        case 'half_even':
            roundUp = twice > divisor || (twice === divisor && quotient % 2n === 1n);
            break;
        case 'down':
            roundUp = false;
            break;
        case 'up':
            roundUp = remainder > 0n;
            break;
        default:
            throw new RangeError(`Unknown rounding mode: ${String(mode)}`);
    }

    return Number((quotient + (roundUp ? 1n : 0n)) * unit);
}

export function format(scaled: number, decimals: number): string {
    const whole = Math.floor(scaled / FACTOR);

    if (decimals === 0) {
        return String(whole);
    }

    const fraction = String(scaled % FACTOR).padStart(DIGITS, '0');

    return `${whole}.${fraction.slice(0, decimals)}`;
}
