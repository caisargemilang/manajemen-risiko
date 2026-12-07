@php
    $isLoggedIn = auth()->check();
    $homeUrl = $isLoggedIn ? route('dashboard') : route('login');
    $homeLabel = $isLoggedIn ? 'Kembali ke Dashboard' : 'Masuk ke Sistem';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title') | {{ config('app.name', 'Manajemen Risiko ITPLN') }}</title>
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
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-[100dvh] flex-col bg-[#F1F5F9] font-sans text-slate-900 antialiased dark:bg-[#0B121C] dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27]">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
            <a href="{{ $homeUrl }}" class="inline-flex min-h-[2.75rem] items-center gap-3 rounded-md">
                <span class="inline-flex items-center rounded-md bg-white px-2 py-1 ring-1 ring-slate-200">
                    <img src="/images/logo_pln.png" alt="Logo Institut Teknologi PLN" width="1024" height="494" class="h-8 w-auto object-contain">
                </span>
                <span class="hidden border-l border-slate-300 pl-3 text-left leading-tight dark:border-slate-700 sm:flex sm:flex-col">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100">Manajemen Risiko</span>
                    <span class="mt-0.5 font-mono text-[11px] font-medium text-slate-600 dark:text-slate-400">ISO 31000 · ITPLN</span>
                </span>
            </a>

            <nav aria-label="Navigasi pemulihan halaman">
                <a href="{{ $homeUrl }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    {{ $homeLabel }}
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content" class="mx-auto flex w-full max-w-3xl flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <section class="w-full rounded-xl border border-slate-300 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-[#111B27] sm:p-8">
            <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">
                Kode Status HTTP @yield('code')
            </p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-3xl">
                @yield('heading')
            </h1>
            <p class="mt-3 text-sm leading-6 text-slate-700 dark:text-slate-300">
                @yield('message')
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a href="{{ $homeUrl }}" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-[#0B2D48] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                    {{ $homeLabel }}
                </a>
                @if ($isLoggedIn)
                    <a href="{{ route('risks.index') }}" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        Buka Risk Register
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        Halaman Login
                    </a>
                @endif
                <button type="button" onclick="window.history.back()" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    Halaman Sebelumnya
                </button>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:bg-[#111B27] dark:text-slate-400">
        Institut Teknologi PLN (ITPLN) · Sistem Manajemen Risiko ISO 31000
    </footer>
</body>
</html>
