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
    <body class="flex min-h-screen flex-col bg-surface font-sans text-content antialiased" data-user="{{ auth()->id() }}">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-action focus:px-4 focus:py-2 focus:text-on-action">
            {{ __('ui.skip_to_content') }}
        </a>

        <x-impersonation-banner />
        <x-offline-banner />

        <header x-data="{ open: false }" x-on:livewire:navigated.window="open = false"
                class="sticky top-0 z-40 border-b border-edge-subtle bg-surface/90 backdrop-blur no-print">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-2 px-4 sm:gap-3">
                <a href="{{ url('/') }}" wire:navigate class="rounded-lg" aria-label="{{ config('app.name') }}">
                    <x-brand-mark />
                </a>

                <nav aria-label="{{ __('ui.nav.label') }}" class="ml-4 hidden items-center gap-1 lg:flex">
                    @if (\App\Support\Tenancy\Tenancy::check() && auth()->check())
                        <x-staff-nav />
                    @else
                        <x-nav-link :href="url('/')" icon="home">{{ __('ui.nav.home') }}</x-nav-link>
                    @endif
                </nav>

                <div class="ml-auto flex items-center gap-1.5 sm:gap-2">
                    @auth
                        <div x-data="{ account: false }" x-on:keydown.escape.window="account = false" x-on:click.outside="account = false" class="relative">
                            <button type="button" x-on:click="account = !account" x-bind:aria-expanded="account.toString()" aria-haspopup="true"
                                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-edge-subtle px-3 text-sm font-medium text-content hover:bg-surface-muted">
                                <x-icon name="users" class="size-4" />
                                <span class="max-w-32 truncate max-sm:sr-only lg:max-xl:sr-only">{{ auth()->user()->name }}</span>
                            </button>
                            <div x-show="account" x-cloak x-transition.opacity.duration.100ms
                                 class="absolute right-0 mt-2 w-60 rounded-xl border border-edge-subtle bg-surface-raised p-2 shadow-lg">
                                <a href="{{ route('account.security') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm hover:bg-surface-muted">{{ __('ui.account.security.title') }}</a>
                                <a href="{{ route('account.devices') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm hover:bg-surface-muted">{{ __('ui.account.devices.title') }}</a>
                                <form method="POST" action="{{ route('logout') }}" data-sign-out>
                                    @csrf
                                    <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium hover:bg-surface-muted">{{ __('ui.auth.logout') }}</button>
                                </form>
                            </div>
                        </div>
                    @endauth
                    <x-locale-switcher />
                    <x-theme-toggle />
                    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-controls="mobile-menu"
                            class="inline-flex size-9 items-center justify-center rounded-lg border border-edge-subtle text-content hover:bg-surface-muted lg:hidden">
                        <span x-show="!open"><x-icon name="menu" /><span class="sr-only">{{ __('ui.menu.open') }}</span></span>
                        <span x-show="open" x-cloak><x-icon name="x" /><span class="sr-only">{{ __('ui.menu.close') }}</span></span>
                    </button>
                </div>
            </div>

            <nav id="mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms aria-label="{{ __('ui.nav.label') }}"
                 class="border-t border-edge-subtle bg-surface px-4 py-3 lg:hidden">
                @if (\App\Support\Tenancy\Tenancy::check() && auth()->check())
                    <x-staff-nav :mobile="true" />
                @else
                    <x-nav-link :href="url('/')" icon="home" class="w-full">{{ __('ui.nav.home') }}</x-nav-link>
                @endif
            </nav>
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:py-10">
            {{ $slot }}
        </main>

        <footer class="border-t border-edge-subtle py-6 text-center text-sm text-muted no-print">
            <p>{{ __('ui.footer', ['year' => now()->year, 'company' => 'Protrixx Tech Solutions']) }}</p>
        </footer>

        <x-permissions-data />
        <x-i18n-data />

        @livewireScripts
    </body>
</html>
