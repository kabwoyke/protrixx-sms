<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ __('ui.console.name') }} · {{ config('app.name') }}</title>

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
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-action focus:px-4 focus:py-2 focus:text-on-action">{{ __('ui.skip_to_content') }}</a>
        <x-offline-banner />

        <header class="sticky top-0 z-40 border-b border-edge-subtle bg-surface/90 backdrop-blur no-print">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
                <a href="{{ route('console.dashboard') }}" wire:navigate class="flex items-center gap-2 rounded-lg" aria-label="{{ __('ui.console.name') }}">
                    <x-brand-mark />
                    <span class="hidden text-sm font-semibold sm:inline">{{ __('ui.console.name') }}</span>
                </a>

                @auth('platform')
                    <nav aria-label="{{ __('ui.nav.label') }}" class="ml-4 flex items-center gap-1">
                        <x-nav-link :href="route('console.dashboard')" icon="home">{{ __('ui.console.nav.schools') }}</x-nav-link>
                        <x-nav-link :href="route('console.audit')" icon="document">{{ __('ui.console.nav.audit') }}</x-nav-link>
                    </nav>
                @endauth

                <div class="ml-auto flex items-center gap-2">
                    @auth('platform')
                        <span class="hidden max-w-40 truncate text-sm text-muted sm:inline">{{ auth('platform')->user()->name }}</span>
                        <form method="POST" action="{{ route('console.logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex h-9 items-center rounded-lg border border-edge-subtle px-3 text-sm font-medium hover:bg-surface-muted">{{ __('ui.auth.logout') }}</button>
                        </form>
                    @endauth
                    <x-locale-switcher />
                    <x-theme-toggle />
                </div>
            </div>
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
