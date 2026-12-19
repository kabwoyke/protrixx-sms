import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { contrastRatio } from '../../resources/js/lib/contrast';

const fixture = JSON.parse(readFileSync(join(__dirname, '..', 'fixtures', 'contrast-parity.json'), 'utf8')) as {
    tolerance: number;
    pairs: { foreground: string; background: string; ratio: number }[];
};

describe('contrast parity with the server', () => {
    for (const pair of fixture.pairs) {
        it(`${pair.foreground} on ${pair.background} is about ${pair.ratio}`, () => {
            expect(Math.abs(contrastRatio(pair.foreground, pair.background) - pair.ratio)).toBeLessThanOrEqual(fixture.tolerance);
        });
    }
});
