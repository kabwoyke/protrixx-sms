import { describe, expect, it } from 'vitest';
import { lookup, translate } from '../../resources/js/i18n';

const dictionary = { js: { sync: { pending: 'Waiting to sync', left: ':count left of :total' } } };

describe('i18n', () => {
    it('finds nested keys', () => {
        expect(lookup(dictionary, 'js.sync.pending')).toBe('Waiting to sync');
    });

    it('returns undefined for missing keys and for non-string nodes', () => {
        expect(lookup(dictionary, 'js.nope')).toBeUndefined();
        expect(lookup(dictionary, 'js.sync')).toBeUndefined();
    });

    it('falls back to the key itself so gaps are visible, not blank', () => {
        expect(translate(dictionary, 'js.missing.key')).toBe('js.missing.key');
    });

    it('replaces :placeholders', () => {
        expect(translate(dictionary, 'js.sync.left', { count: 2, total: 5 })).toBe('2 left of 5');
    });
});
