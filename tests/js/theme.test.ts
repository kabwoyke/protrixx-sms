import { describe, expect, it } from 'vitest';
import { parsePreference, resolveTheme } from '../../resources/js/theme';

describe('theme resolution', () => {
    it('falls back to system for missing or unknown values', () => {
        expect(parsePreference(null)).toBe('system');
        expect(parsePreference('purple')).toBe('system');
    });

    it('keeps explicit preferences', () => {
        expect(parsePreference('light')).toBe('light');
        expect(parsePreference('dark')).toBe('dark');
    });

    it('follows the operating system only for the system preference', () => {
        expect(resolveTheme('system', true)).toBe('dark');
        expect(resolveTheme('system', false)).toBe('light');
        expect(resolveTheme('light', true)).toBe('light');
        expect(resolveTheme('dark', false)).toBe('dark');
    });
});
