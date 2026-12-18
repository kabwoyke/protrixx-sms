<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        {{-- Set the theme before first paint to avoid a flash. Keep in step with resources/js/theme.ts. --}}
        <script data-navigate-once>
            (function () {
                var stored = null;
                try { stored = localStorage.getItem('protrixx.theme'); } catch (e) {}
                var dark = stored === 'dark' || (stored !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-content antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-action focus:px-4 focus:py-2 focus:text-on-action">
            {{ __('ui.skip_to_content') }}
        </a>

        <x-offline-banner />

        <header x-data="{ open: false }" x-on:livewire:navigated.window="open = false"
                class="sticky top-0 z-40 border-b border-edge-subtle bg-surface/90 backdrop-blur no-print">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
                <a href="{{ url('/') }}" wire:navigate class="rounded-lg" aria-label="{{ config('app.name') }}">
                    <x-brand-mark />
                </a>

                <nav aria-label="{{ __('ui.nav.label') }}" class="ml-4 hidden items-center gap-1 md:flex">
                    <x-nav-link :href="url('/')" icon="home">{{ __('ui.nav.home') }}</x-nav-link>
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    <x-locale-switcher />
                    <x-theme-toggle />
                    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-controls="mobile-menu"
                            class="inline-flex size-9 items-center justify-center rounded-lg border border-edge-subtle text-content hover:bg-surface-muted md:hidden">
                        <span x-show="!open"><x-icon name="menu" /><span class="sr-only">{{ __('ui.menu.open') }}</span></span>
                        <span x-show="open" x-cloak><x-icon name="x" /><span class="sr-only">{{ __('ui.menu.close') }}</span></span>
                    </button>
                </div>
            </div>

            <nav id="mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms aria-label="{{ __('ui.nav.label') }}"
                 class="border-t border-edge-subtle bg-surface px-4 py-3 md:hidden">
                <x-nav-link :href="url('/')" icon="home" class="w-full">{{ __('ui.nav.home') }}</x-nav-link>
            </nav>
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:py-10">
            {{ $slot }}
        </main>

        <footer class="border-t border-edge-subtle py-6 text-center text-sm text-muted no-print">
            <p>{{ __('ui.footer', ['year' => now()->year, 'company' => 'Protrixx Tech Solutions']) }}</p>
        </footer>

        <x-i18n-data />

        @livewireScripts
    </body>
</html>
