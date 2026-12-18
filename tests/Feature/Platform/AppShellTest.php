<?php

declare(strict_types=1);

use App\Livewire\Platform\Home;
use Livewire\Livewire;

it('renders the home page inside the app shell', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="#main"', escape: false)
        ->assertSee('wire:navigate', escape: false)
        ->assertSee(__('ui.home.title'));
});

it('shows the planned modules, each marked as not live yet', function (): void {
    $response = $this->get('/')->assertOk();

    foreach (['learners', 'curriculum', 'assessment', 'reports', 'fees', 'messages'] as $module) {
        $response->assertSee(__("ui.home.modules.{$module}.title"));
    }

    expect(substr_count($response->getContent(), __('ui.home.soon')))->toBe(6);
});

it('offers a mobile menu and labelled controls', function (): void {
    $this->get('/')
        ->assertSee('id="mobile-menu"', escape: false)
        ->assertSee(__('ui.menu.open'))
        ->assertSee(__('ui.theme.toggle'))
        ->assertSee(__('ui.language.label'));
});

it('renders the home component with a translated title', function (): void {
    Livewire::test(Home::class)
        ->assertOk()
        ->assertSee(__('ui.home.tagline'));
});

it('serves Swahili when the locale is sw', function (): void {
    app()->setLocale('sw');

    Livewire::test(Home::class)->assertSee('Karibu Protrixx SMS');
});

it('shows a translated error page for each status we style', function (int $status): void {
    $this->view("errors.{$status}")
        ->assertSee(__("ui.errors.{$status}.title"))
        ->assertSee(__('ui.back_home'));
})->with([403, 404, 419, 429, 500, 503]);

it('returns the styled 404 page for unknown routes', function (): void {
    $this->get('/definitely-not-a-page')
        ->assertNotFound()
        ->assertSee(__('ui.errors.404.title'));
});
