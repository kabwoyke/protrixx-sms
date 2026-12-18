/** WCAG 2.1 contrast helpers. Pure, framework-free; also used by the school-accent darkening in Phase 1. */

export function hexToRgb(hex: string): [number, number, number] {
    const match = /^#([0-9a-f]{6})$/i.exec(hex.trim());
    if (!match || match[1] === undefined) {
        throw new Error(`Expected a 6-digit hex colour, got "${hex}"`);
    }
    const value = parseInt(match[1], 16);
    return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
}

export function relativeLuminance(hex: string): number {
    const [r, g, b] = hexToRgb(hex).map((channel) => {
        const c = channel / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    }) as [number, number, number];
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrastRatio(foreground: string, background: string): number {
    const a = relativeLuminance(foreground);
    const b = relativeLuminance(background);
    const [lighter, darker] = a >= b ? [a, b] : [b, a];
    return (lighter + 0.05) / (darker + 0.05);
}
