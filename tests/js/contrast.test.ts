import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { contrastRatio } from '../../resources/js/lib/contrast';

const root = join(__dirname, '..', '..');
const css = readFileSync(join(root, 'resources/css/tokens.css'), 'utf8');

function block(selector: string): string {
    const start = css.indexOf(selector);
    expect(start, `block "${selector}" not found in tokens.css`).toBeGreaterThan(-1);
    return css.slice(css.indexOf('{', start) + 1, css.indexOf('}', start));
}

function vars(body: string): Record<string, string> {
    const out: Record<string, string> = {};
    for (const [, name, value] of body.matchAll(/--([a-z0-9-]+):\s*(#[0-9a-f]{6})\s*;/gi)) {
        out[name as string] = value as string;
    }
    return out;
}

const brand = vars(block('@theme {'));
const light = vars(block(':root'));
const dark = vars(block('.dark'));

const AA_TEXT = 4.5;
const AA_UI = 3;

type Pair = [foreground: string, background: string, minimum: number];

const semanticPairs: Pair[] = [
    ['text', 'surface', AA_TEXT],
    ['text', 'surface-muted', AA_TEXT],
    ['text', 'surface-raised', AA_TEXT],
    ['text-muted', 'surface', AA_TEXT],
    ['text-muted', 'surface-muted', AA_TEXT],
    ['text-muted', 'surface-raised', AA_TEXT],
    ['on-action', 'action', AA_TEXT],
    ['on-action', 'action-hover', AA_TEXT],
    ['link', 'surface', AA_TEXT],
    ['link', 'surface-muted', AA_TEXT],
    ['link', 'surface-raised', AA_TEXT],
    ['border', 'surface', AA_UI],
    ['border', 'surface-muted', AA_UI],
    ['border', 'surface-raised', AA_UI],
    ['focus-ring', 'surface', AA_UI],
    ['focus-ring', 'surface-muted', AA_UI],
    ['action', 'surface', AA_UI],
    ['brand-soft-text', 'brand-soft', AA_TEXT],
    ['text', 'brand-soft', AA_TEXT],
    ['danger', 'surface', AA_TEXT],
    ['danger', 'surface-muted', AA_TEXT],
    ['danger', 'surface-raised', AA_TEXT],
    ['danger-soft-text', 'danger-soft', AA_TEXT],
    ['success-soft-text', 'success-soft', AA_TEXT],
];

describe.each([
    ['light', light],
    ['dark', dark],
] as const)('%s theme semantic tokens meet WCAG AA', (_name, tokens) => {
    it.each(semanticPairs)('%s on %s is at least %s:1', (fg, bg, minimum) => {
        expect(tokens[fg], `--${fg} missing`).toBeDefined();
        expect(tokens[bg], `--${bg} missing`).toBeDefined();
        const ratio = contrastRatio(tokens[fg] as string, tokens[bg] as string);
        expect(ratio, `${fg} ${tokens[fg]} on ${bg} ${tokens[bg]} = ${ratio.toFixed(2)}`).toBeGreaterThanOrEqual(minimum);
    });
});

describe('brand ramp rules from PLAN 5.7', () => {
    const c = (name: string) => brand[`color-${name}`] as string;

    it('keeps the brand primary at #149EE2', () => {
        expect(c('primary-500').toLowerCase()).toBe('#149ee2');
    });

    it.each(['primary-700', 'primary-800', 'primary-900'])('white text on %s passes AA', (shade) => {
        expect(contrastRatio('#ffffff', c(shade))).toBeGreaterThanOrEqual(AA_TEXT);
    });

    it('ink text on primary-500 passes AA', () => {
        expect(contrastRatio(c('ink'), c('primary-500'))).toBeGreaterThanOrEqual(AA_TEXT);
    });

    it('primary-600 on white is large-text only (at least 3:1, below 4.5:1)', () => {
        const ratio = contrastRatio(c('primary-600'), '#ffffff');
        expect(ratio).toBeGreaterThanOrEqual(AA_UI);
        expect(ratio).toBeLessThan(AA_TEXT);
    });

    it('white on primary-500 fails AA, which is why it is banned', () => {
        expect(contrastRatio('#ffffff', c('primary-500'))).toBeLessThan(AA_UI);
    });
});

function files(dir: string, ext: string[]): string[] {
    return readdirSync(dir).flatMap((entry) => {
        const path = join(dir, entry);
        return statSync(path).isDirectory() ? files(path, ext) : ext.some((e) => path.endsWith(e)) ? [path] : [];
    });
}

describe('source guards', () => {
    const views = files(join(root, 'resources/views'), ['.blade.php']);

    it('never puts white text on primary-500', () => {
        const offenders = views.filter((file) =>
            readFileSync(file, 'utf8')
                .split('\n')
                .some((line) => line.includes('bg-primary-500') && /text-white|text-on-primary/.test(line)),
        );
        expect(offenders).toEqual([]);
    });

    it('never uses raw hex colours in views (use tokens)', () => {
        const offenders = views.filter((file) => /#[0-9a-f]{6}\b|#[0-9a-f]{3}\b(?![\w-])/i.test(readFileSync(file, 'utf8').replace(/&#\d+;|href="#[^"]*"/g, '')));
        expect(offenders).toEqual([]);
    });
});
