export type ThemePreference = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';

export const THEME_STORAGE_KEY = 'protrixx.theme';

export function parsePreference(value: string | null): ThemePreference {
    return value === 'light' || value === 'dark' ? value : 'system';
}

export function resolveTheme(preference: ThemePreference, systemPrefersDark: boolean): ResolvedTheme {
    if (preference === 'system') {
        return systemPrefersDark ? 'dark' : 'light';
    }
    return preference;
}

export function applyTheme(root: HTMLElement, theme: ResolvedTheme): void {
    root.classList.toggle('dark', theme === 'dark');
}

/** Alpine data for the theme toggle: cycles light, dark, system. */
export function themeToggle() {
    return {
        preference: 'system' as ThemePreference,

        init(): void {
            this.preference = parsePreference(localStorage.getItem(THEME_STORAGE_KEY));
            window
                .matchMedia('(prefers-color-scheme: dark)')
                .addEventListener('change', () => this.apply());
        },

        cycle(): void {
            const order: ThemePreference[] = ['light', 'dark', 'system'];
            const next = order[(order.indexOf(this.preference) + 1) % order.length] as ThemePreference;
            this.preference = next;
            if (next === 'system') {
                localStorage.removeItem(THEME_STORAGE_KEY);
            } else {
                localStorage.setItem(THEME_STORAGE_KEY, next);
            }
            this.apply();
        },

        apply(): void {
            const dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            applyTheme(document.documentElement, resolveTheme(this.preference, dark));
        },
    };
}
