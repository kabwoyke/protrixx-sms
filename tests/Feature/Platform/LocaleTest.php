<?php

declare(strict_types=1);

use App\Support\I18n\JsTranslations;

/**
 * @param  array<mixed>  $items
 * @return list<string>
 */
function flattenLangKeys(array $items, string $prefix = ''): array
{
    $keys = [];
    foreach ($items as $key => $value) {
        $keys = is_array($value)
            ? [...$keys, ...flattenLangKeys($value, $prefix.$key.'.')]
            : [...$keys, $prefix.$key];
    }

    return $keys;
}

it('has the same keys in every language file as English', function (): void {
    $english = glob(lang_path('en/*.php')) ?: [];
    expect($english)->not->toBeEmpty();

    foreach (array_keys(config('protrixx.locales')) as $locale) {
        foreach ($english as $path) {
            $file = basename($path);
            $translated = lang_path("{$locale}/{$file}");

            expect(file_exists($translated))->toBeTrue("lang/{$locale}/{$file} is missing");
            expect(flattenLangKeys(require $translated))
                ->toEqualCanonicalizing(flattenLangKeys(require $path), "lang/{$locale}/{$file} keys differ from lang/en/{$file}");
        }
    }
});

it('has no empty translations', function (): void {
    foreach (array_keys(config('protrixx.locales')) as $locale) {
        foreach (glob(lang_path("{$locale}/*.php")) ?: [] as $path) {
            foreach (flattenLangKeys(require $path) as $key) {
                expect(trim((string) data_get(require $path, $key)))->not->toBe('', "{$locale} {$key} is empty");
            }
        }
    }
});

it('uses Accept-Language when there is no cookie', function (): void {
    $this->withHeader('Accept-Language', 'sw,en;q=0.5')->get('/')
        ->assertOk()
        ->assertSee('<html lang="sw"', escape: false)
        ->assertSee('Karibu Protrixx SMS');
});

it('falls back to the app default for unsupported languages', function (): void {
    $this->withHeader('Accept-Language', 'fr-FR,de;q=0.8')->get('/')
        ->assertOk()
        ->assertSee('<html lang="en"', escape: false);
});

it('prefers the locale cookie over Accept-Language', function (): void {
    $this->withCookie('locale', 'sw')
        ->withHeader('Accept-Language', 'en')
        ->get('/')
        ->assertSee('<html lang="sw"', escape: false);
});

it('ignores a cookie holding an unsupported locale', function (): void {
    $this->withCookie('locale', '../../etc/passwd')->get('/')
        ->assertOk()
        ->assertSee('<html lang="en"', escape: false);
});

it('stores the chosen locale in a cookie and returns to the previous page', function (): void {
    $this->from('/')->post(route('locale.update'), ['locale' => 'sw'])
        ->assertRedirect('/')
        ->assertCookie('locale', 'sw');
});

it('rejects unsupported locales without setting a cookie', function (): void {
    $this->from('/')->post(route('locale.update'), ['locale' => 'xx'])
        ->assertSessionHasErrors('locale')
        ->assertCookieMissing('locale');
});

it('embeds the active locale strings for browser code', function (): void {
    $this->withCookie('locale', 'sw')->get('/')
        ->assertSee('id="i18n-data"', escape: false)
        ->assertSee('data-locale="sw"', escape: false)
        ->assertSee('Imesawazishwa');
});

it('fills gaps in the JS payload from the fallback locale', function (): void {
    app()->setLocale('sw');
    config()->set('app.fallback_locale', 'en');

    $payload = app(JsTranslations::class)->forCurrentLocale();

    expect($payload['js']['sync']['synced'])->toBe('Imesawazishwa');
});
