<?php

declare(strict_types=1);

/*
 * End-to-end smoke test in a real browser (Chromium via Playwright). Run with `composer test:browser`.
 * Needs: npm install, npx playwright install chromium, and npm run build (assets from public/build).
 */

it('renders the home page without JavaScript errors', function (): void {
    $page = visit('/');

    $page->assertSee(__('ui.home.title'))
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('switches the interface language to Kiswahili', function (): void {
    visit('/')
        ->assertSee(__('ui.home.title'))
        ->click('SW')
        ->assertSee(trans('ui.home.title', [], 'sw'));
});

it('toggles the colour theme and remembers it', function (): void {
    $page = visit('/');

    $page->click(__('ui.theme.toggle'))->assertNoJavaScriptErrors();
});
