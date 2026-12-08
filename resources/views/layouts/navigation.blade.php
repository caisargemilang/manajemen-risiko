@php
    $navYear = $navActivePeriod?->year ?? 2026;
    $navUnread = (int) ($navUnreadCount ?? 0);
    $navItems = ($navRecentNotifications ?? collect())->map(fn ($n) => [
        'id' => $n->id,
        'type' => $n->type,
        'requires_action' => (bool) $n->requires_action,
        'title' => $n->title,
        'message' => $n->message,
        'action_url' => $n->action_url,
        'read_url' => route('notifications.read', $n),
        'time' => $n->created_at?->format('d/m/Y H:i') ?? '',
    ])->values();
@endphp
<nav aria-label="Bilah utilitas atas" class="sticky top-0 z-40 border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27] print:hidden">
    <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:h-16 lg:px-8">
        {{-- Kiri: Tombol Menu Drawer (Mobile/Tablet) + Indikator Konteks Periode (Desktop) --}}
        <div class="flex min-w-0 items-center gap-3">
            <button type="button"
                    @click="sidebarOpen = ! sidebarOpen"
                    :aria-expanded="sidebarOpen.toString()"
                    aria-label="Buka menu navigasi utama"
                    class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 lg:hidden">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span>Menu</span>
            </button>

            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md bg-white px-2 py-1 ring-1 ring-slate-200 lg:hidden">
                <img src="/images/logo_pln.png" alt="Logo Institut Teknologi PLN" width="1024" height="494" class="h-7 w-auto object-contain">
            </a>

            <div class="hidden min-w-0 items-center gap-2 lg:flex">
                <span class="rounded border border-slate-300 bg-slate-50 px-2.5 py-1 font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    Periode {{ request('period_year', $navYear) }}
                </span>
                <span class="truncate text-xs font-medium text-slate-600 dark:text-slate-300">
                    {{ Auth::user()->isAdmin() ? 'Administrator Sistem Risiko ITPLN' : (Auth::user()->riskUnit?->name ?? Auth::user()->name) }}
                </span>
            </div>
        </div>

        {{-- Kanan: Report, Lonceng Notifikasi + Tandai Telah Dibaca, Tema, dan Akun --}}
        <div class="flex shrink-0 items-center gap-2">
            <a href="{{ route('risks.export.excel', ['period_year' => request('period_year', $navYear)]) }}"
               class="hidden min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 sm:inline-flex"
               title="Unduh laporan Excel rekapitulasi">
                <svg class="h-4 w-4 shrink-0 text-[#0F766E] dark:text-teal-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span>Report {{ request('period_year', $navYear) }}</span>
            </a>

            {{-- Lonceng Notifikasi + Bar "Tandai telah dibaca" untuk Notifikasi Informasi --}}
            <div class="relative"
                 x-data="notificationBell({ unreadCount: @js($navUnread), initialItems: @js($navItems), pollUrl: @js(route('notifications.poll')) })"
                 @keydown.escape.window="open = false">
                <button type="button"
                        @click="open = !open; if (open) refresh()"
                        :aria-expanded="open.toString()"
                        aria-label="Buka panel notifikasi"
                        class="relative inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                    </svg>
                    <span x-show="unreadCount > 0"
                          x-cloak
                          x-text="unreadCount > 99 ? '99+' : unreadCount"
                          class="absolute -right-1.5 -top-1.5 inline-flex min-h-[1.25rem] min-w-[1.25rem] items-center justify-center rounded-full bg-[#0B2D48] px-1 font-mono text-[10px] font-bold text-white dark:bg-teal-600"></span>
                </button>

                <div x-show="open"
                     x-cloak
                     @click.outside="open = false"
                     class="absolute right-0 mt-2 w-[min(22rem,calc(100vw-2rem))] sm:w-96 overflow-hidden rounded-lg border border-slate-300 bg-white shadow-xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Notifikasi Aktif</p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300"><span class="font-mono font-bold" x-text="unreadCount"></span> aktif pada lonceng</p>
                        </div>
                        <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#0F766E] underline underline-offset-4 dark:text-teal-300">
                            Pusat Notifikasi
                        </a>
                    </div>

                    <div class="max-h-96 divide-y divide-slate-200 overflow-y-auto dark:divide-slate-800">
                        <template x-if="items.length === 0">
                            <p class="px-4 py-6 text-center text-xs text-slate-600 dark:text-slate-300">Tidak ada notifikasi aktif saat ini.</p>
                        </template>
                        <template x-for="item in items" :key="item.id">
                            <div class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <a :href="item.action_url || '{{ route('notifications.index') }}'"
                                   @click.prevent="handleClick(item, '{{ route('notifications.index') }}')"
                                   class="block px-4 py-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-950 dark:text-white" x-text="item.title"></p>
                                        <span class="shrink-0 rounded border border-slate-300 bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                              x-text="item.requires_action ? 'Perlu Aksi' : 'Informasi'"></span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-700 dark:text-slate-300" x-text="item.message"></p>
                                    <p class="mt-1 font-mono text-[10px] text-slate-500 dark:text-slate-400" x-text="item.time"></p>
                                </a>

                                {{-- Bar klik langsung "Tandai telah dibaca" khusus notifikasi informasi / pengumuman biasa --}}
                                <template x-if="!item.requires_action">
                                    <div class="border-t border-slate-200 bg-slate-100 px-4 py-1.5 dark:border-slate-800 dark:bg-[#162232]">
                                        <button type="button"
                                                @click.stop="markAsRead(item)"
                                                :disabled="busyIds.includes(item.id)"
                                                class="inline-flex min-h-[2.75rem] w-full items-center justify-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold text-[#0B2D48] transition-colors hover:bg-slate-200 active:bg-slate-300 disabled:opacity-60 dark:text-teal-300 dark:hover:bg-slate-800">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>
                                            </svg>
                                            <span x-text="busyIds.includes(item.id) ? 'Menandai...' : 'Tandai telah dibaca'">Tandai telah dibaca</span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <button x-data="themeSwitch" type="button" @click="toggle()" :aria-pressed="dark.toString()" aria-label="Ganti tema tampilan" class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z"/></svg>
                <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></svg>
                <span class="hidden sm:inline" x-text="dark ? 'Terang' : 'Gelap'">Gelap</span>
            </button>

            <x-dropdown align="right" width="56">
                <x-slot name="trigger">
                    <button type="button" class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                        <span class="max-w-[9rem] truncate sm:max-w-[12rem]">{{ Auth::user()->riskUnit?->code ?: Auth::user()->name }}</span>
                        <svg class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="border-b border-slate-200 px-4 py-2 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ Auth::user()->isAdmin() ? 'Administrator Sistem Risiko' : (Auth::user()->riskUnit?->name ?? 'Akun Unit Kerja') }}</p>
                        <p class="truncate">{{ Auth::user()->email }}</p>
                    </div>
                    <div class="sm:hidden">
                        <x-dropdown-link :href="route('risks.export.excel', ['period_year' => request('period_year', $navYear)])">
                            Report {{ request('period_year', $navYear) }} (.xlsx)
                        </x-dropdown-link>
                    </div>
                    <x-dropdown-link :href="route('notifications.index')">
                        Pusat Notifikasi ({{ $navUnread }} Aktif)
                    </x-dropdown-link>
                    <x-dropdown-link :href="route('profile.edit')">
                        Profil &amp; Kata Sandi
                    </x-dropdown-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block min-h-[2.75rem] w-full px-4 py-2 text-start text-sm font-semibold leading-5 text-rose-700 transition duration-150 ease-in-out hover:bg-rose-50 focus:bg-rose-50 focus:outline-none dark:text-rose-300 dark:hover:bg-rose-950/40">
                            Keluar Sistem
                        </button>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</nav>
