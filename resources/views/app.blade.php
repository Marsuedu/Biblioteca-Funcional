<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <!-- Theme initialization to avoid FOUC -->
        <script>
            (() => {
                const storageKey = 'theme';
                const stored = localStorage.getItem(storageKey);
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = stored ? stored === 'dark' : prefersDark;
                if (isDark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                window.__setTheme = (dark) => {
                    try {
                        if (dark) {
                            document.documentElement.classList.add('dark');
                            localStorage.setItem(storageKey, 'dark');
                        } else {
                            document.documentElement.classList.remove('dark');
                            localStorage.setItem(storageKey, 'light');
                        }
                    } catch (e) { /* ignore */ }
                };
            })();
        </script>

        <!-- Scripts -->
        @routes
        @vite('resources/js/app.js')
        @inertiaHead
    </head>
    <body class="font-sans antialiased min-h-screen bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100">
        @inertia

        <!-- Theme toggle button -->
        <button id="theme-toggle" type="button" aria-label="Cambiar tema"
                class="fixed z-[9999] bottom-4 right-4 inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white/90 px-4 py-2 text-sm font-medium shadow-md backdrop-blur-md hover:bg-white dark:border-gray-700 dark:bg-gray-800/90 dark:hover:bg-gray-800">
            <!-- Text will be set by script -->
        </button>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('theme-toggle');
                if (!btn) return;
                const updateLabel = () => {
                    const isDark = document.documentElement.classList.contains('dark');
                    btn.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
                };
                btn.addEventListener('click', () => {
                    const isDark = document.documentElement.classList.contains('dark');
                    if (typeof window.__setTheme === 'function') {
                        window.__setTheme(!isDark);
                    }
                    updateLabel();
                });
                updateLabel();
            });
        </script>
    </body>
</html>
