<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'StreamTrack: Pelacak Penghasilan Streaming')</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('streamtrack_theme');
                var preferred = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                var theme = (saved === 'dark' || saved === 'light') ? saved : preferred;
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://api.fontshare.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=general-sans@500,600,700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..600;1,9..40,400..600&family=JetBrains+Mono:wght@400;500&display=swap">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a href="#main-content" class="visually-hidden-focusable position-fixed top-0 start-0 m-3 btn btn-solid theme-primary z-3">
        Lewati ke konten utama
    </a>

    <header class="st-navbar">
        <div class="st-container">
            <div class="d-flex align-items-center justify-content-between gap-3 py-1">
                <a href="{{ route('dashboard') }}" class="st-brand">
                    <span class="st-brand-mark" aria-hidden="true"></span>
                    <span>StreamTrack</span>
                </a>

                <nav aria-label="Navigasi utama" class="d-none md:d-flex align-items-center gap-1">
                    <a href="#ringkasan" class="st-nav-link">Ringkasan</a>
                    <a href="#import-laporan" class="st-nav-link">Import Laporan</a>
                    <a href="#riwayat-transaksi" class="st-nav-link">Riwayat Transaksi</a>
                </nav>

                <div class="d-flex align-items-center gap-2">
                    <button
                        type="button"
                        class="btn btn-outline theme-secondary btn-sm px-3 st-btn-subtle-lift"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Ubah mode warna terang atau gelap"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                        </svg>
                        <span class="d-none sm:d-inline" data-theme-label>Mode Gelap</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-outline theme-secondary btn-sm px-3 md:d-none"
                        data-mobile-menu-toggle
                        aria-expanded="false"
                        aria-controls="mobileNavPanel"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16"></path>
                        </svg>
                        <span>Menu</span>
                    </button>
                </div>
            </div>

            <div class="collapse md:d-none pb-3 border-top border-subtle mt-1 pt-2" id="mobileNavPanel">
                <nav aria-label="Navigasi seluler" class="d-flex flex-column gap-1">
                    <a href="#ringkasan" class="st-nav-link">Ringkasan Penghasilan</a>
                    <a href="#import-laporan" class="st-nav-link">Import Laporan</a>
                    <a href="#riwayat-transaksi" class="st-nav-link">Riwayat Transaksi</a>
                </nav>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-grow-1 py-4 md:py-5">
        <div class="st-container">
            @yield('content')
        </div>
    </main>

    <footer class="border-top py-4 mt-auto">
        <div class="st-container d-flex flex-column sm:flex-row sm:align-items-center justify-content-between gap-2">
            <p class="mb-0 small st-muted">
                StreamTrack: Rekap donasi Saweria dan SociaBuzz dalam satu catatan bersih.
            </p>
            <p class="mb-0 small st-muted st-tabular">
                Zona waktu tampilan: WIB (Asia/Jakarta)
            </p>
        </div>
    </footer>
</body>
</html>
