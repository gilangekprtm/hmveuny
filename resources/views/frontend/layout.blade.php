<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#007317">
    <meta name="author" content="Biro Kominfo HMVE">
    <script>
        // Terapkan tema sebelum browser menampilkan halaman.
        (() => {
            const key = 'hmve-theme';
            const system = window.matchMedia('(prefers-color-scheme: dark)');
            const root = document.documentElement;
            const toolbar = document.querySelector('meta[name="theme-color"]');
            let preference;
            let button;

            function applyTheme() {
                const dark = preference === 'dark' || (preference !== 'light' && system.matches);
                root.dataset.theme = dark ? 'dark' : 'light';
                toolbar.content = dark ? '#0b1410' : '#007317';
                if (button) {
                    button.title = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
                    button.setAttribute('aria-label', button.title);
                }
            }

            function restoreTheme() {
                try {
                    preference = localStorage.getItem(key);
                } catch {
                    // Penyimpanan bisa diblokir oleh browser.
                }
                applyTheme();
            }

            restoreTheme();
            system.addEventListener('change', applyTheme);
            window.addEventListener('storage', (event) => {
                if (event.key === key || event.key === null) restoreTheme();
            });
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) restoreTheme();
            });
            document.addEventListener('DOMContentLoaded', () => {
                button = document.querySelector('[data-theme-toggle]');
                button.addEventListener('click', () => {
                    preference = root.dataset.theme === 'dark' ? 'light' : 'dark';
                    applyTheme();
                    try {
                        localStorage.setItem(key, preference);
                    } catch {
                        // Tema tetap berfungsi di halaman ini tanpa penyimpanan.
                    }
                });
                applyTheme();
                button.hidden = false;
            });
        })();
    </script>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/hmve.jpg') }}">
    <title>@yield('title')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top" class="hmve-site bg-page font-hmve text-ink antialiased">
    <a href="#utama" class="sr-only focus:not-sr-only focus:fixed focus:z-60 focus:bg-page focus:p-4">Lewati navigasi</a>
    <header class="sticky top-0 z-50 bg-page">
        <nav class="site-frame relative flex min-h-16 items-center justify-between gap-2 max-[22rem]:gap-1 sm:min-h-18 sm:gap-4 lg:min-h-21" aria-label="Navigasi utama">
            <x-hmve-brand />
            @section('navigation')
                <x-hmve-theme-toggle />
                <a href="{{ route('home') }}" class="site-button bg-hmve text-white hover:bg-forest">
                    <x-hmve-icon name="left" /> <span><span class="max-sm:sr-only">Kembali ke </span>Beranda</span>
                </a>
            @show
        </nav>
    </header>
    <main id="utama">
        @yield('content')
    </main>
    @section('footer')
        <footer class="site-frame py-7 text-center text-sm text-muted">
            <x-hmve-credit class="text-brand-ink" />
        </footer>
    @show
    @include('components.toast-notifications')
</body>
</html>
