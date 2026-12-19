import { describe, expect, it } from 'vitest';
import { can, holdsAny, parseAbilities } from '../../resources/js/permissions';

describe('parseAbilities', () => {
    it('reads a list of names', () => {
        expect([...parseAbilities('["roles:view","audit:view"]')]).toEqual(['roles:view', 'audit:view']);
    });

    it('grants nothing for missing, empty or malformed input', () => {
        for (const input of [null, undefined, '', '{not json', 'null', '"roles:view"', '{"roles:view":true}', '7']) {
            expect(parseAbilities(input).size, String(input)).toBe(0);
        }
    });

    it('keeps only strings from a mixed list', () => {
        const held = parseAbilities('[1, null, "roles:view", {"a":1}]');

        expect([...held]).toEqual(['roles:view']);
        expect(held.has('1')).toBe(false);
    });
});

describe('holdsAny', () => {
    const held = parseAbilities('["roles:view"]');

    it('is true only for held abilities, and any-of when several are given', () => {
        expect(holdsAny(held, ['roles:view'])).toBe(true);
        expect(holdsAny(held, ['roles:manage'])).toBe(false);
        expect(holdsAny(held, ['roles:manage', 'roles:view'])).toBe(true);
        expect(holdsAny(held, [])).toBe(false);
    });
});

describe('can (no page available)', () => {
    it('is false outside a browser rather than throwing', () => {
        expect(can('roles:view')).toBe(false);
    });
});
