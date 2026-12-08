@php
    $govTab = request()->query('tab', 'periods');
    $isAdmin = auth()->user()->isAdmin();
    $navUnread = (int) ($navUnreadCount ?? 0);

    $activeClass = 'bg-[#F5B700] text-[#071B2C] font-bold shadow-sm';
    $inactiveClass = 'text-slate-200 font-medium hover:bg-[#133E61] hover:text-white active:bg-[#0D2E49]';
    $baseLinkClass = 'group flex min-h-[2.75rem] items-center justify-between gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5B700]';
@endphp

{{-- Backdrop Drawer Mobile / Tablet (< lg) --}}
<div x-show="sidebarOpen"
     x-cloak
     x-transition.opacity
     @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden print:hidden"
     aria-hidden="true"></div>

{{-- Sidebar Vertikal Korporat ITPLN (Kiri Fixed di Desktop, Drawer di Mobile/Tablet) --}}
<aside aria-label="Navigasi sidebar utama"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-white/10 bg-[#0B2D48] text-slate-100 transition-transform duration-200 ease-out dark:bg-[#071624] lg:sticky lg:top-0 lg:z-30 lg:h-[100dvh] lg:translate-x-0 print:hidden">

    {{-- Plakat Logo Resmi ITPLN --}}
    <div class="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 flex-col items-center rounded-lg bg-white px-3 py-2.5 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5B700]">
            <img src="/images/logo_pln.png"
                 alt="Logo Institut Teknologi PLN"
                 width="1024"
                 height="494"
                 fetchpriority="high"
                 class="h-9 w-auto object-contain">
            <span class="mt-1 font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B2D48]">Manajemen Risiko · ISO 31000</span>
        </a>

        <button type="button"
                @click="sidebarOpen = false"
                aria-label="Tutup menu navigasi"
                class="inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-white/20 text-slate-100 hover:bg-[#133E61] lg:hidden">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Daftar Menu Navigasi Vertikal --}}
    <nav aria-label="Menu utama aplikasi" class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        <div class="space-y-1">
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-300">Menu Utama</p>

            @php
                $isDash = request()->routeIs('dashboard');
                $sidebarPeriodParams = request()->filled('period_year') ? ['period_year' => request()->query('period_year')] : [];
            @endphp
            <a href="{{ route('dashboard', $sidebarPeriodParams) }}" @if ($isDash) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isDash ? $activeClass : $inactiveClass }}">
                <span class="flex items-center gap-3">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10Zm10 8h8V11h-8v10ZM3 21h8v-6H3v6Zm10-10h8V3h-8v8Z"/>
                    </svg>
                    <span>Dashboard</span>
                </span>
            </a>

            @php $isRisks = request()->routeIs('risks.index') || request()->routeIs('risks.edit'); @endphp
            <a href="{{ route('risks.index', $sidebarPeriodParams) }}" @if ($isRisks) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isRisks ? $activeClass : $inactiveClass }}">
                <span class="flex items-center gap-3">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7v5c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V7l-8-4Z"/>
                    </svg>
                    <span>Risk Register</span>
                </span>
            </a>

            @if ($isAdmin)
                @php $isCat = request()->routeIs('admin.governance.*') && $govTab === 'categories'; @endphp
                <a href="{{ route('admin.governance.index', ['tab' => 'categories']) }}" @if ($isCat) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isCat ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5l8 8-7 7-8-8V5a2 2 0 0 1 2-2Z"/>
                        </svg>
                        <span>Category</span>
                    </span>
                </a>

                @php $isSasaran = request()->routeIs('admin.governance.*') && $govTab === 'objectives'; @endphp
                <a href="{{ route('admin.governance.index', ['tab' => 'objectives']) }}" @if ($isSasaran) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isSasaran ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/>
                        </svg>
                        <span>Sasaran</span>
                    </span>
                </a>

                @php $isUnit = request()->routeIs('admin.risk-units.*'); @endphp
                <a href="{{ route('admin.risk-units.index') }}" @if ($isUnit) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isUnit ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 11h2m2 0h2M9 15h2m2 0h2"/>
                        </svg>
                        <span>Unit Kerja</span>
                    </span>
                </a>

                @php $isPosts = request()->routeIs('admin.announcements.*'); @endphp
                <a href="{{ route('admin.announcements.index') }}" @if ($isPosts) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isPosts ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>
                        </svg>
                        <span>Posts</span>
                    </span>
                </a>
            @else
                @php $isPosts = request()->routeIs('posts.*'); @endphp
                <a href="{{ route('posts.index') }}" @if ($isPosts) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isPosts ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>
                        </svg>
                        <span>Posts</span>
                    </span>
                </a>
            @endif

            @php $isDocs = request()->routeIs('documents.*'); @endphp
            <a href="{{ route('documents.index') }}" @if ($isDocs) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isDocs ? $activeClass : $inactiveClass }}">
                <span class="flex items-center gap-3">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                    </svg>
                    <span>Document</span>
                </span>
            </a>

            @php $isNotif = request()->routeIs('notifications.*'); @endphp
            <a href="{{ route('notifications.index') }}"
               @if ($isNotif) aria-current="page" @endif
               x-data="{ count: @js($navUnread) }"
               @notifications-updated.window="count = Number($event.detail?.unreadCount ?? count)"
               class="{{ $baseLinkClass }} {{ $isNotif ? $activeClass : $inactiveClass }}">
                <span class="flex items-center gap-3">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                    </svg>
                    <span>Pusat Notifikasi</span>
                </span>
                <span x-show="count > 0"
                      x-cloak
                      x-text="count > 99 ? '99+' : count"
                      class="inline-flex min-h-[1.35rem] min-w-[1.35rem] items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-bold {{ $isNotif ? 'bg-[#071B2C] text-white' : 'bg-[#F5B700] text-[#071B2C]' }}">
                    {{ $navUnread }}
                </span>
            </a>
        </div>

        @if ($isAdmin)
            <div class="space-y-1 border-t border-white/10 pt-4">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-300">Tata Kelola Admin</p>

                @php $isPeriods = request()->routeIs('admin.governance.*') && $govTab === 'periods'; @endphp
                <a href="{{ route('admin.governance.index', ['tab' => 'periods']) }}" @if ($isPeriods) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isPeriods ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        <span>Periode &amp; Unlock</span>
                    </span>
                </a>

                @php $isAudit = request()->routeIs('admin.audit-trail.*'); @endphp
                <a href="{{ route('admin.audit-trail.index') }}" @if ($isAudit) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isAudit ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        <span>Audit Trail Unit</span>
                    </span>
                </a>

                @php $isAccounts = request()->routeIs('admin.accounts.*'); @endphp
                <a href="{{ route('admin.accounts.index') }}" @if ($isAccounts) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isAccounts ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm4 10v-2a4 4 0 0 0-3-3.87"/>
                        </svg>
                        <span>Akun Unit 2026</span>
                    </span>
                </a>

                @php
                    $isMaint = request()->routeIs('admin.maintenance.*');
                    $maintActive = (bool) ($navMaintenanceEnabled ?? false);
                @endphp
                <a href="{{ route('admin.maintenance.index') }}" @if ($isMaint) aria-current="page" @endif class="{{ $baseLinkClass }} {{ $isMaint ? $activeClass : $inactiveClass }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/>
                        </svg>
                        <span>Mode Maintenance</span>
                    </span>
                    @if ($maintActive)
                        <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $isMaint ? 'bg-[#071B2C] text-white' : 'bg-[#F5B700] text-[#071B2C]' }}">AKTIF</span>
                    @endif
                </a>
            </div>
        @endif
    </nav>

    {{-- Ringkasan Identitas Pengguna di Bawah Sidebar --}}
    <div class="border-t border-white/10 px-4 py-3 text-xs text-slate-200">
        <p class="truncate font-bold text-white">{{ Auth::user()->isAdmin() ? 'Administrator Sistem' : (Auth::user()->riskUnit?->code ?? 'Unit Kerja') }}</p>
        <p class="truncate text-[11px] text-slate-300">{{ Auth::user()->email }}</p>
    </div>
</aside>
