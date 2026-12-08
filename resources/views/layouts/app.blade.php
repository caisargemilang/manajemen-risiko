<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' - ' : '' }}{{ config('app.name', 'Manajemen Risiko ITPLN') }}</title>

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
    </head>
    <body data-mutation-ok="{{ session()->has('ok') ? '1' : '' }}" class="font-sans antialiased bg-[#F4F6F8] text-slate-900 dark:bg-[#0B121B] dark:text-slate-100">
        <div data-scroll-progress class="pointer-events-none fixed inset-x-0 top-0 z-50 h-0.5 origin-left scale-x-0 bg-[#0F766E] dark:bg-teal-400 print:hidden" aria-hidden="true"></div>
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-md focus:bg-[#0B2D48] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
            Lewati ke konten utama
        </a>

        <div x-data="{ sidebarOpen: false }"
             @keydown.escape.window="sidebarOpen = false"
             class="flex min-h-[100dvh] w-full">

            @include('layouts.sidebar')

            <div class="flex min-h-[100dvh] min-w-0 flex-1 flex-col">
                @include('layouts.navigation')

                @if (($navMaintenanceEnabled ?? false) && auth()->user()?->isAdmin())
                    <div role="status" class="border-b border-amber-400 bg-amber-100 px-4 py-2 text-xs font-semibold text-amber-950 dark:border-amber-700 dark:bg-amber-950/70 dark:text-amber-100 print:hidden">
                        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 sm:px-2 lg:px-4">
                            <span>Mode Maintenance sedang AKTIF. Hanya akun Administrator yang dapat mengakses sistem saat ini.</span>
                            <a href="{{ route('admin.maintenance.index') }}" class="underline underline-offset-4 hover:text-amber-800 dark:hover:text-amber-200">
                                Kelola / Nonaktifkan
                            </a>
                        </div>
                    </div>
                @endif

                @if (isset($header))
                    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27] print:hidden">
                        <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8 lg:py-5">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <main id="main-content" class="min-w-0 flex-1">
                    {{ $slot }}
                </main>

                <footer class="mt-12 border-t border-slate-200 bg-white py-5 text-xs text-slate-700 dark:border-slate-800 dark:bg-[#111B27] dark:text-slate-300 print:hidden">
                    <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">Sistem Manajemen Risiko ISO 31000</span>
                            <span class="mx-1.5 text-slate-400">·</span>
                            <span>Institut Teknologi PLN (ITPLN)</span>
                            <span class="mx-1.5 text-slate-400">·</span>
                            <span class="font-mono">SK-6/DKU.MBU/10/2023</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 font-medium">
                            <a href="{{ route('risks.template.excel') }}" class="underline underline-offset-4 hover:text-[#0F766E] dark:hover:text-teal-300">Unduh Template Excel Kosong (.xlsx)</a>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
