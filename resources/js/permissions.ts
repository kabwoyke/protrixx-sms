/**
 * Abilities of the signed-in person in this school, read from <script id="permissions-data">.
 * For showing or hiding interface only: it is not security. Every action is authorised again on
 * the server.
 */

/** Turns the page's JSON into a set of ability names. Anything unexpected grants nothing. */
export function parseAbilities(text: string | null | undefined): ReadonlySet<string> {
    if (text === null || text === undefined || text === '') {
        return new Set();
    }

    try {
        const parsed: unknown = JSON.parse(text);

        return new Set(Array.isArray(parsed) ? parsed.filter((item): item is string => typeof item === 'string') : []);
    } catch {
        return new Set();
    }
}

/** True if any of the given abilities is held. */
export function holdsAny(held: ReadonlySet<string>, names: readonly string[]): boolean {
    return names.some((name) => held.has(name));
}

let cached: ReadonlySet<string> | null = null;

function fromPage(): ReadonlySet<string> {
    if (cached === null) {
        const element = typeof document === 'undefined' ? null : document.getElementById('permissions-data');
        cached = parseAbilities(element?.textContent);
    }

    return cached;
}

/** True if the person holds the ability (any of them, when several are given). */
export function can(...names: string[]): boolean {
    return holdsAny(fromPage(), names);
}

/** Forget what was read, so the next call reads the page again (after wire:navigate). */
export function resetPermissions(): void {
    cached = null;
}
