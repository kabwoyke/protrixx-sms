<?php

declare(strict_types=1);

namespace App\Support\I18n;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Translation\Translator;

/**
 * Builds the translation payload shared with browser code (see resources/js/i18n.ts).
 */
final class JsTranslations
{
    public function __construct(private readonly Translator $translator) {}

    /**
     * Strings for the active locale, with the fallback locale filling any gaps.
     *
     * @return array<string, array<mixed>>
     */
    public function forCurrentLocale(): array
    {
        $loader = $this->translator->getLoader();
        $locale = $this->translator->getLocale();
        $fallback = (string) config('app.fallback_locale');

        $payload = [];
        foreach ((array) config('protrixx.js_lang_files') as $file) {
            $file = (string) $file;
            $payload[$file] = array_replace_recursive(
                $this->load($loader, $fallback, $file),
                $this->load($loader, $locale, $file),
            );
        }

        return $payload;
    }

    /**
     * @return array<mixed>
     */
    private function load(Loader $loader, string $locale, string $file): array
    {
        return $loader->load($locale, $file);
    }
}
