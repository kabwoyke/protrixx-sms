/** Browser-side translations. The server embeds the active locale's `js` lang files as JSON (<x-i18n-data />). */

export type Dictionary = Record<string, unknown>;

export function lookup(dictionary: Dictionary, key: string): string | undefined {
    let node: unknown = dictionary;
    for (const part of key.split('.')) {
        if (typeof node !== 'object' || node === null) {
            return undefined;
        }
        node = (node as Dictionary)[part];
    }
    return typeof node === 'string' ? node : undefined;
}

/** Laravel-style `:name` placeholders. */
export function translate(dictionary: Dictionary, key: string, replacements: Record<string, string | number> = {}): string {
    const template = lookup(dictionary, key) ?? key;
    return Object.entries(replacements).reduce((text, [name, value]) => text.replaceAll(`:${name}`, String(value)), template);
}

let cached: Dictionary | null = null;

export function loadDictionary(doc: Document = document): Dictionary {
    const element = doc.getElementById('i18n-data');
    try {
        return element?.textContent ? (JSON.parse(element.textContent) as Dictionary) : {};
    } catch {
        return {};
    }
}

/** Translate using the page's embedded dictionary, e.g. t('js.sync.pending'). Missing keys return the key. */
export function t(key: string, replacements: Record<string, string | number> = {}): string {
    cached ??= loadDictionary();
    return translate(cached, key, replacements);
}

/** Wire-navigate swaps the body, which carries a fresh dictionary: drop the cache. */
export function resetDictionaryCache(): void {
    cached = null;
}
