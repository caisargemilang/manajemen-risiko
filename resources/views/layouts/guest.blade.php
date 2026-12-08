@php
    $cardTitle = $cardTitle ?? (isset($attributes) ? $attributes->get('card-title') : null) ?? 'Masuk ke Ruang Kerja';
    $cardSubtitle = $cardSubtitle ?? (isset($attributes) ? $attributes->get('card-subtitle') : null) ?? 'Setiap akun Pimpinan Unit Kerja hanya mengakses dan mengelola Buku Unit risikonya sendiri.';
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $cardTitle }} - {{ config('app.name', 'Manajemen Risiko ITPLN') }}</title>

        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('itpln_theme');
                    if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                        document.documentElement.classList.add('dark');
                    }
                } catch (_) {}
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @media (max-height: 540px) {
                .login-header-inner { padding-top: 0.35rem !important; padding-bottom: 0.2rem !important; }
                .login-logo-box { padding: 0.25rem 0.5rem !important; }
                .login-logo-img { height: 1.4rem !important; }
                .login-main-grid { padding-top: 0.25rem !important; padding-bottom: 0.25rem !important; gap: 0.75rem !important; align-items: center !important; }
                .login-hero-desc, .login-hero-stats, .login-card-subtitle, .login-footer-wrap { display: none !important; }
                .login-card-box { padding: 0.75rem 1rem !important; max-width: 34rem !important; }
                .login-card-title { font-size: 1rem !important; line-height: 1.25 !important; }
                .login-card-body { margin-top: 0.45rem !important; }
                .login-form-stack { gap: 0.4rem !important; }
                .login-form-stack > * + * { margin-top: 0.4rem !important; }
                .login-remember-row { padding-top: 0 !important; }
                .login-submit-row { padding-top: 0.15rem !important; }
            }
            @media (max-height: 540px) and (min-width: 520px) {
                .login-fields-grid { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 0.625rem !important; }
                .login-fields-grid > * + * { margin-top: 0 !important; }
            }
            @media (max-height: 540px) and (min-width: 760px) {
                .login-main-grid { grid-template-columns: minmax(0, 1fr) minmax(24rem, 27rem) !important; gap: 1.25rem !important; }
                .login-hero-section { order: 1 !important; }
                .login-card-box { order: 2 !important; justify-self: end !important; }
            }
        </style>
    </head>
    <body class="font-sans antialiased text-slate-900 dark:text-slate-100" style="background-color:#071B2C;">
        <a href="#email" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-white focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-slate-950">
            Langsung ke kolom email
        </a>

        <div data-login-stage class="relative isolate flex min-h-[100dvh] flex-col justify-between overflow-x-clip">
            {{-- Foto gedung kampus ITPLN full-bleed + lapisan gradien gelap terukur untuk kontras teks putih >= 7.5:1 --}}
            <img data-login-parallax
                 src="/images/itpln-campus.jpg"
                 alt="Gedung Kampus Institut Teknologi PLN"
                 width="1448"
                 height="1086"
                 fetchpriority="high"
                 class="pointer-events-none absolute object-cover will-change-transform"
                 style="inset:-20px; width:calc(100% + 40px); height:calc(100% + 40px); max-width:none; object-position:62% center;">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true"
                 style="background: linear-gradient(180deg, rgba(4,16,28,0.68) 0%, rgba(4,16,28,0.14) 22%, rgba(4,16,28,0.14) 78%, rgba(4,16,28,0.82) 100%), linear-gradient(95deg, rgba(4,16,28,0.86) 0%, rgba(6,24,38,0.78) 54%, rgba(7,27,44,0.48) 100%);"></div>

            {{-- Bilah kepala institusi --}}
            <header data-login-nav class="relative z-10">
                <div class="login-header-inner mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-5 pt-5 sm:px-8 lg:px-12">
                    <a href="{{ route('login') }}" class="inline-flex min-h-[2.75rem] items-center gap-3.5 rounded-lg">
                        <span class="login-logo-box inline-flex items-center rounded-xl bg-white px-3.5 py-2 shadow-sm">
                            <img src="/images/logo_pln.png"
                                 alt="Logo Resmi Institut Teknologi PLN"
                                 width="1024"
                                 height="494"
                                 fetchpriority="high"
                                 class="login-logo-img h-8 w-auto object-contain sm:h-9">
                        </span>
                        <span class="hidden sm:block">
                            <span class="block text-xs font-bold uppercase tracking-wider text-white">Institut Teknologi PLN (ITPLN)</span>
                            <span class="block text-xs font-medium text-slate-200">Portal Tata Kelola Risiko Terpadu</span>
                        </span>
                    </a>

                    <nav aria-label="Utilitas halaman autentikasi" class="flex items-center gap-2">
                        @unless (request()->routeIs('login'))
                            <a href="{{ route('login') }}"
                               class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-white/20 px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-950/90"
                               style="background-color: rgba(4, 15, 26, 0.74);">
                                Halaman Masuk
                            </a>
                        @endunless
                        <button x-data="themeSwitch" type="button" @click="toggle()" :aria-pressed="dark.toString()"
                                class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-lg border border-white/20 px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-950/90 active:bg-slate-950"
                                style="background-color: rgba(4, 15, 26, 0.74);">
                            <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z"/></svg>
                            <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></svg>
                            <span x-text="dark ? 'Mode Terang' : 'Mode Gelap'">Mode Gelap</span>
                        </button>
                    </nav>
                </div>
            </header>

            {{-- Kartu autentikasi berada di urutan DOM pertama agar langsung terlihat di viewport kecil & urutan Tab logis --}}
            <main id="main-content" class="login-main-grid relative z-10 mx-auto grid w-full max-w-7xl flex-1 grid-cols-1 items-center gap-6 px-4 py-4 sm:gap-8 sm:px-8 sm:py-6 lg:grid-cols-[minmax(0,1fr)_27.5rem] lg:gap-14 lg:px-12">
                <section id="login-card"
                         data-login-card
                         aria-labelledby="login-heading"
                         class="login-card-box w-full max-w-md justify-self-center rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824] sm:p-8 lg:order-last lg:justify-self-end">
                    <h2 id="login-heading" data-login-form-item class="login-card-title text-xl font-bold text-slate-950 dark:text-white">{{ $cardTitle }}</h2>
                    <p data-login-form-item class="login-card-subtitle mt-1.5 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $cardSubtitle }}</p>
                    <div data-login-form-item class="login-card-body mt-6">
                        {{ $slot }}
                    </div>
                </section>

                <section class="login-hero-section min-w-0 max-w-2xl text-white lg:order-first" aria-labelledby="site-title">
                    <p data-login-reveal class="font-mono text-xs font-semibold uppercase tracking-wider text-teal-300">
                        ISO 31000 · SK-6/DKU.MBU/10/2023 · Organisasi ITPLN 2026
                    </p>
                    <h1 id="site-title" data-login-reveal class="mt-2 break-words hyphens-none font-bold tracking-tight text-white sm:mt-3"
                        style="font-size: clamp(1.35rem, 2.9vw, 2.75rem); line-height: 1.16;">
                        Kendali Eksposur &amp; Buku Unit Risiko Institusi
                    </h1>
                    <p data-login-reveal class="login-hero-desc mt-3 max-w-xl text-sm leading-6 text-slate-100 sm:mt-4 sm:text-base sm:leading-7">
                        Sistem pencatatan <strong>Risk Register 1</strong> (SS/SK, RKA, RACI), <strong>Risk Register 2</strong> (Inherent, Existing Control, Residual, Treatment, After Mitigation), serta <strong>Monitoring &amp; Evidence</strong> dengan isolasi penuh antar-unit kerja.
                    </p>

                    <dl data-login-reveal class="login-hero-stats mt-5 grid grid-cols-1 overflow-hidden rounded-xl border border-white/20 sm:mt-7 sm:grid-cols-3"
                        style="background-color: rgba(3, 10, 18, 0.74);">
                        <div class="border-b border-white/15 px-4 py-3 sm:border-b-0 sm:border-r sm:py-3.5">
                            <dt class="text-xs font-medium text-slate-200">Struktur 2026</dt>
                            <dd class="mt-0.5 font-mono text-base font-bold text-white sm:mt-1 sm:text-lg">34 Unit Kerja</dd>
                        </div>
                        <div class="border-b border-white/15 px-4 py-3 sm:border-b-0 sm:border-r sm:py-3.5">
                            <dt class="text-xs font-medium text-slate-200">Sasaran Renstra</dt>
                            <dd class="mt-0.5 font-mono text-base font-bold text-white sm:mt-1 sm:text-lg">SS 01 s/d SS 08</dd>
                        </div>
                        <div class="px-4 py-3 sm:py-3.5">
                            <dt class="text-xs font-medium text-slate-200">Standar Evaluasi</dt>
                            <dd class="mt-0.5 font-mono text-base font-bold text-white sm:mt-1 sm:text-lg">Matriks 5 x 5</dd>
                        </div>
                    </dl>
                </section>
            </main>

            {{-- Bilah kaki ringkas dalam satu layar penuh --}}
            <footer data-login-footer class="login-footer-wrap relative z-10">
                <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-2 px-5 pb-4 text-xs text-slate-200 sm:px-8 lg:px-12">
                    <span>Institut Teknologi PLN · Sistem Manajemen Risiko ISO 31000</span>
                    <span>Akses Buku Unit terisolasi per pimpinan unit kerja</span>
                </div>
            </footer>
        </div>
    </body>
</html>
