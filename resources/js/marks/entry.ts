import { level, outOf } from '../lib/grading';

/** What a cell holds. All empty means no entry. */
export interface Value {
    score: string | null;
    level: string | null;
    absent: boolean;
    /** Missing on changes queued before exempt existed. */
    exempt?: boolean;
}

export interface Rules {
    out_of: number | null;
    scheme: unknown;
}

export type Parsed = { ok: true; value: Value } | { ok: false; code: 'invalid_score' | 'out_of_range' | 'unknown_level' };

export const EMPTY: Value = { score: null, level: null, absent: false, exempt: false };

export function sameValue(a: Value, b: Value): boolean {
    return a.score === b.score && a.level === b.level && a.absent === b.absent && (a.exempt ?? false) === (b.exempt ?? false);
}

/** What someone typed or pasted: a mark, a level code, "AB" for absent, "EX" for exempt, or nothing. */
export function parseInput(text: string, rules: Rules): Parsed {
    const typed = text.trim();
    if (typed === '') {
        return { ok: true, value: EMPTY };
    }
    if (/^(a|ab|abs|absent)$/i.test(typed)) {
        return { ok: true, value: { ...EMPTY, absent: true } };
    }

    if (/^(ex|exempt)$/i.test(typed)) {
        return { ok: true, value: { ...EMPTY, exempt: true } };
    }

    if (rules.out_of === null) {
        const bands = (rules.scheme as { bands: { code: string }[] }).bands;
        const band = bands.find((each) => each.code.toLowerCase() === typed.toLowerCase());

        return band === undefined ? { ok: false, code: 'unknown_level' } : { ok: true, value: { ...EMPTY, level: band.code } };
    }

    if (!/^[0-9]{1,4}(\.[0-9]{1,6})?$/.test(typed)) {
        return { ok: false, code: 'invalid_score' };
    }

    return Number(typed) > rules.out_of ? { ok: false, code: 'out_of_range' } : { ok: true, value: { ...EMPTY, score: typed } };
}

export function display(value: Value): string {
    if (value.exempt) {
        return 'EX';
    }

    return value.absent ? 'AB' : (value.score ?? value.level ?? '');
}

/** The level a device expects. The server decides; this is only shown while waiting for it. */
export function preview(value: Value, rules: Rules): string {
    if (value.absent || value.exempt) {
        return '';
    }

    const result =
        rules.out_of === null
            ? level(rules.scheme, value.level)
            : value.score === null
              ? null
              : outOf(rules.scheme, value.score, rules.out_of);

    return result?.status === 'graded' ? result.band : '';
}

/** A column copied from a spreadsheet: one value per line, the first column of each. */
export function pasteColumn(text: string): string[] {
    const lines = text.split(/\r\n|\r|\n/).map((line) => (line.split('\t')[0] ?? '').trim());
    while (lines.length > 0 && lines[lines.length - 1] === '') {
        lines.pop();
    }

    return lines;
}
