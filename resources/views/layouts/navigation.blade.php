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
    $govTab = request()->query('tab', 'periods');
@endphp
<nav x-data="{ open: false }" aria-label="Navigasi utama" class="sticky top-0 z-40 border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27] print:hidden">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-3">
            <div class="flex items-center gap-4 lg:gap-5">
                <a href="{{ route('dashboard') }}" class="rounded-md py-1 shrink-0">
                    <x-application-logo />
                </a>

                {{-- Bagian F.3: Penataan Menu Navbar yang Bersih --}}
                <div class="hidden xl:flex xl:items-center xl:gap-3.5">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>
                    <x-nav-link :href="route('risks.index')" :active="request()->routeIs('risks.index') || request()->routeIs('risks.edit')">
                        Risk Register
                    </x-nav-link>
                    @if (auth()->user()->isAdmin())
                        <x-nav-link :href="route('admin.governance.index', ['tab' => 'categories'])" :active="request()->routeIs('admin.governance.*') && $govTab === 'categories'">
                            Category
                        </x-nav-link>
                        <x-nav-link :href="route('admin.governance.index', ['tab' => 'objectives'])" :active="request()->routeIs('admin.governance.*') && $govTab === 'objectives'">
                            Sasaran
                        </x-nav-link>
                        <x-nav-link :href="route('admin.risk-units.index')" :active="request()->routeIs('admin.risk-units.*')">
                            Unit Kerja
                        </x-nav-link>
                        <x-nav-link :href="route('admin.announcements.index')" :active="request()->routeIs('admin.announcements.*')">
                            Posts
                        </x-nav-link>
                        <x-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                            Document
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('posts.index')" :active="request()->routeIs('posts.*')">
                            Posts
                        </x-nav-link>
                        <x-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                            Document
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <div class="hidden md:flex md:items-center md:gap-2">
                <a href="{{ route('risks.export.excel', ['period_year' => request('period_year', $navYear)]) }}"
                   class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                   title="Unduh laporan Excel rekapitulasi">
                    <svg class="h-4 w-4 shrink-0 text-[#0F766E] dark:text-teal-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    <span>Report {{ request('period_year', $navYear) }}</span>
                </a>

                {{-- Lonceng Notifikasi (Bagian A.1: Tanpa pembedaan warna, aksi hilang setelah eksekusi, informasi hilang setelah diklik) --}}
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
                         class="absolute right-0 mt-2 w-80 sm:w-96 overflow-hidden rounded-lg border border-slate-300 bg-white shadow-xl dark:border-slate-700 dark:bg-[#0F1824]">
                        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Notifikasi Aktif</p>
                                <p class="text-[11px] text-slate-600 dark:text-slate-300"><span class="font-mono font-bold" x-text="unreadCount"></span> aktif pada lonceng</p>
                            </div>
                            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#0F766E] underline underline-offset-4 dark:text-teal-300">
                                Pusat Notifikasi
                            </a>
                        </div>

                        <div class="max-h-80 divide-y divide-slate-200 overflow-y-auto dark:divide-slate-800">
                            <template x-if="items.length === 0">
                                <p class="px-4 py-6 text-center text-xs text-slate-600 dark:text-slate-300">Tidak ada notifikasi aktif saat ini.</p>
                            </template>
                            <template x-for="item in items" :key="item.id">
                                <a :href="item.action_url || '{{ route('notifications.index') }}'"
                                   @click.prevent="handleClick(item, '{{ route('notifications.index') }}')"
                                   class="block px-4 py-3 transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-950 dark:text-white" x-text="item.title"></p>
                                        <span class="shrink-0 rounded border border-slate-300 bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                              x-text="item.requires_action ? 'Perlu Aksi' : 'Informasi'"></span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-700 dark:text-slate-300" x-text="item.message"></p>
                                    <p class="mt-1 font-mono text-[10px] text-slate-500 dark:text-slate-400" x-text="item.time"></p>
                                </a>
                            </template>
                        </div>
                    </div>
                </div>

                <button x-data="themeSwitch" type="button" @click="toggle()" :aria-pressed="dark.toString()" class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z"/></svg>
                    <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></svg>
                    <span x-text="dark ? 'Terang' : 'Gelap'">Gelap</span>
                </button>

                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                            <span class="max-w-[11rem] truncate">{{ Auth::user()->riskUnit?->code ?: Auth::user()->name }}</span>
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
                        @if (Auth::user()->isAdmin())
                            <x-dropdown-link :href="route('admin.governance.index', ['tab' => 'periods'])">
                                Periode, Tenggat &amp; Unlock
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.audit-trail.index')">
                                Riwayat &amp; Audit Trail Unit
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.accounts.index')">
                                Akun Pimpinan Unit 2026
                            </x-dropdown-link>
                        @endif
                        <x-dropdown-link :href="route('notifications.index')">
                            Notifikasi ({{ $navUnread }} Aktif)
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

            <div class="flex items-center gap-2 xl:hidden">
                <a href="{{ route('notifications.index') }}" aria-label="Notifikasi" class="relative inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 md:hidden">
                    <span>Notif</span>
                    @if ($navUnread > 0)
                        <span class="ml-1 rounded-full bg-[#0B2D48] px-1.5 py-0.5 font-mono text-[10px] font-bold text-white dark:bg-teal-600">{{ $navUnread }}</span>
                    @endif
                </a>

                <button x-data="themeSwitch" type="button" @click="toggle()" :aria-pressed="dark.toString()" aria-label="Ganti tema tampilan" class="inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 md:hidden">
                    <span x-text="dark ? 'Terang' : 'Gelap'">Gelap</span>
                </button>

                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="mobile-nav-panel" class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Menu</span>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-nav-panel" :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27] xl:hidden">
        <div class="space-y-1 pt-2 pb-3">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('risks.index')" :active="request()->routeIs('risks.*')">
                Risk Register
            </x-responsive-nav-link>
            @if (auth()->user()->isAdmin())
                <x-responsive-nav-link :href="route('admin.governance.index', ['tab' => 'categories'])" :active="request()->routeIs('admin.governance.*') && $govTab === 'categories'">
                    Category
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.governance.index', ['tab' => 'objectives'])" :active="request()->routeIs('admin.governance.*') && $govTab === 'objectives'">
                    Sasaran
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.risk-units.index')" :active="request()->routeIs('admin.risk-units.*')">
                    Unit Kerja
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.announcements.index')" :active="request()->routeIs('admin.announcements.*')">
                    Posts
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                    Document
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.governance.index', ['tab' => 'periods'])" :active="request()->routeIs('admin.governance.*') && $govTab === 'periods'">
                    Periode, Tenggat &amp; Unlock
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.audit-trail.index')" :active="request()->routeIs('admin.audit-trail.*')">
                    Riwayat &amp; Audit Trail Unit
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.accounts.index')" :active="request()->routeIs('admin.accounts.*')">
                    Akun Pimpinan Unit 2026
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('posts.index')" :active="request()->routeIs('posts.*')">
                    Posts
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                    Document
                </x-responsive-nav-link>
            @endif
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                Notifikasi ({{ $navUnread }})
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('risks.export.excel', ['period_year' => request('period_year', $navYear)])">
                Report {{ request('period_year', $navYear) }} (.xlsx)
            </x-responsive-nav-link>
        </div>

        <div class="border-t border-slate-200 pt-3 pb-3 dark:border-slate-800">
            <div class="px-4">
                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ Auth::user()->name }}</div>
                <div class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ Auth::user()->riskUnit?->name ?? Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil &amp; Kata Sandi
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block min-h-[2.75rem] w-full border-l-4 border-transparent py-2.5 pe-4 ps-3 text-start text-base font-semibold text-rose-700 transition duration-150 ease-in-out hover:border-rose-300 hover:bg-rose-50 focus:outline-none dark:text-rose-300 dark:hover:bg-rose-950/40">
                        Keluar Sistem
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
