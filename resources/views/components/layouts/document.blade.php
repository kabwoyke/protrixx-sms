@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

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
        {{ $head ?? '' }}
    </head>
    <body class="min-h-screen bg-surface font-sans text-content antialiased">
        {{ $slot }}
    </body>
</html>
