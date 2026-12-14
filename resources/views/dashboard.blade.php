@php
    use App\Models\Risk;

    $reductionPct = $avgInherent > 0 ? max(0, round((($avgInherent - $avgTarget) / $avgInherent) * 100)) : 0;
    $rankedRisks = $rankedRisks ?? $strategicRisks;
@endphp
<x-app-layout>
    <x-slot name="header">
        <div data-corp-masthead class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">
                        ISO 31000 · SK-6/DKU.MBU/10/2023 · Periode {{ $selectedPeriod->year }}
                    </span>
                    <span class="text-slate-300 dark:text-slate-600">|</span>
                    <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold {{ $selectedPeriod->isOpen() ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' : 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200' }}">
                        {{ $selectedPeriod->isOpen() ? 'Status Sesi: OPEN (' . ($selectedPeriod->active_phase === 'monitoring' ? 'Fase Monitoring TW-' . $selectedPeriod->active_quarter : 'Fase Perencanaan') . ')' : 'Arsip Historis (Read-Only)' }}
                    </span>
                    <span class="inline-flex items-center rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        {{ $isAdmin ? 'Otoritas Admin: Konsolidasi Seluruh Unit Kerja' : 'Isolasi Unit Aktif: Khusus ' . (auth()->user()->riskUnit?->name ?? auth()->user()->name) }}
                    </span>
                </div>

                <h1 class="mt-2 text-[clamp(1.5rem,2.5vw,2.15rem)] font-bold leading-tight tracking-tight text-slate-950 dark:text-white">
                    {{ $isAdmin ? 'Ikhtisar Eksposur & Pengawasan Risiko Institusi' : 'Kendali Eksposur & Tindak Lanjut Risiko Unit Kerja' }}
                </h1>

                <p class="mt-2 text-sm leading-6 text-slate-700 dark:text-slate-300">
                    @if ($isAdmin)
                        Manajemen risiko periode <strong>{{ $selectedPeriod->year }}</strong> merangkum <strong>{{ $totalRisks }}</strong> entri lintas unit kerja ITPLN, dengan <strong>{{ $outsideAppetiteRisks }}</strong> risiko berada di atas garis batas Risk Appetite.
                    @elseif ($totalRisks > 0)
                        Manajemen risiko untuk <strong>{{ auth()->user()->riskUnit?->name ?? auth()->user()->name }}</strong> pada periode <strong>{{ $selectedPeriod->year }}</strong> mencatat <strong>{{ $totalRisks }}</strong> entri milik unit Anda sendiri ({{ $completedRisks }} selesai dilaksanakan, {{ $outsideAppetiteRisks }} di luar batas Risk Appetite).
                    @else
                        Manajemen risiko untuk <strong>{{ auth()->user()->riskUnit?->name ?? auth()->user()->name }}</strong> pada periode <strong>{{ $selectedPeriod->year }}</strong>. Ruang kerja ini dikunci khusus bagi unit Anda dan belum memiliki entri tercatat.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <form method="GET" action="{{ route('dashboard') }}" class="inline-flex items-center">
                    <label for="dash_period" class="sr-only">Pilih Periode Tahun</label>
                    <select id="dash_period" name="period_year" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white pr-8 font-mono text-xs font-bold text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($periods as $p)
                            <option value="{{ $p->year }}" @selected($p->id === $selectedPeriod->id)>
                                Periode {{ $p->year }} ({{ $p->isOpen() ? 'Open' : 'Arsip' }})
                            </option>
                        @endforeach
                    </select>
                </form>

                @if ($isAdmin)
                    <a href="{{ route('admin.audit-trail.index') }}" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                        Audit Trail Unit
                    </a>
                @endif
                <a href="{{ route('risks.export.excel', ['period_year' => $selectedPeriod->year]) }}" class="inline-flex min-h-[2.75rem] items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <span>Download Report {{ $selectedPeriod->year }}</span>
                </a>
                <a href="{{ route('risks.pdf.download', ['period_year' => $selectedPeriod->year]) }}" download="report-risk-register-itpln-{{ $selectedPeriod->year }}.pdf" class="inline-flex min-h-[2.75rem] items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <span>Unduh PDF {{ $selectedPeriod->year }} (.pdf)</span>
                </a>
                <a href="{{ route('risks.pdf', ['period_year' => $selectedPeriod->year]) }}" target="_blank" rel="noopener" class="inline-flex min-h-[2.75rem] items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <span>Cetak PDF {{ $selectedPeriod->year }}</span>
                </a>
                <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}{{ $isAdmin ? '' : '#form-risiko' }}" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-[#084B66] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0B2D48] dark:bg-teal-700 dark:hover:bg-teal-600">
                    <span>{{ $isAdmin ? 'Buka Buku Unit' : ($selectedPeriod->active_phase === 'monitoring' ? 'Isi Monitoring Triwulan' : 'Buka Buku Unit') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div x-data="dashboardFreshness({
            url: @js(route('dashboard.freshness', ['period_year' => $selectedPeriod->year], false)),
            signature: @js($dashboardSignature ?? ''),
            initialCheckedAt: @js(now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB')
         })"
         data-dashboard-signature="{{ $dashboardSignature ?? '' }}"
         class="mx-auto max-w-7xl space-y-7 px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-slate-200 bg-white px-4 py-2 text-xs text-slate-700 dark:border-slate-800 dark:bg-[#0F1824] dark:text-slate-300 print:hidden">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-slate-800 dark:text-slate-200">Terakhir diperbarui:</span>
                <span class="font-mono font-bold text-slate-950 dark:text-white" x-text="lastUpdatedAt">{{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span>
                <span x-show="checking" x-cloak class="text-[11px] font-medium text-[#0F766E] dark:text-teal-300">· Memeriksa pembaruan...</span>
            </div>
            <button type="button"
                    @click="manualRefresh()"
                    :disabled="checking"
                    class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-2.64-6.36M21 3v6h-6"/></svg>
                <span x-text="checking ? 'Menyegarkan...' : 'Segarkan Data'">Segarkan Data</span>
            </button>
        </div>

        <template x-if="staleNotice">
            <div role="status" aria-live="polite" class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-teal-400 bg-teal-50 px-4 py-3 text-xs font-semibold text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-100 print:hidden">
                <span>Pembaruan data risiko terbaru telah tersedia pada periode {{ $selectedPeriod->year }}.</span>
                <button type="button" @click="reloadNow()" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0F766E] px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">
                    Muat Ulang Dashboard
                </button>
            </div>
        </template>
        {{-- PENGUMUMAN GLOBAL & TERTARGET --}}
        @if ($announcements->isNotEmpty())
            <section data-corp-section class="space-y-3" aria-label="Pengumuman resmi manajemen risiko">
                @foreach ($announcements as $ann)
                    <article class="rounded-lg border border-teal-400 bg-white p-4 shadow-sm dark:border-teal-700 dark:bg-[#0F1824] sm:px-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-[#0B2D48] px-2 py-0.5 text-[11px] font-bold text-white dark:bg-teal-700">{{ $ann->label }}</span>
                                <span class="rounded border px-2 py-0.5 text-[11px] font-semibold {{ $ann->scope === 'global' ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/50 dark:text-teal-200' : 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200' }}">
                                    {{ $ann->scope === 'global' ? 'Pengumuman Global Seluruh Unit' : 'Pengumuman Khusus Unit Terpilih' }}
                                </span>
                            </div>
                            <span class="font-mono text-[11px] text-slate-600 dark:text-slate-400">{{ $ann->created_at?->format('d/m/Y') }}</span>
                        </div>
                        <h2 class="mt-2 text-sm font-bold text-slate-950 dark:text-white">{{ $ann->title }}</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-700 dark:text-slate-300">{{ $ann->body }}</p>
                    </article>
                @endforeach
            </section>
        @endif

        {{-- INFORMASI TENGGAT WAKTU PERIODE AKTIF --}}
        <section data-corp-section class="grid gap-3 rounded-lg border border-slate-300 bg-white p-4 text-xs dark:border-slate-800 dark:bg-[#0F1824] sm:grid-cols-3 sm:px-5">
            <div>
                <p class="font-semibold text-slate-600 dark:text-slate-400">Fase Aktif Periode {{ $selectedPeriod->year }}</p>
                <p class="mt-0.5 font-bold text-slate-950 dark:text-white">{{ $selectedPeriod->phaseLabel() }}</p>
            </div>
            <div>
                <p class="font-semibold text-slate-600 dark:text-slate-400">Tenggat Fase Perencanaan (Tahap 1 s/d 5)</p>
                <p class="mt-0.5 font-mono font-bold {{ $selectedPeriod->isPlanningDeadlinePassed() ? 'text-rose-700 dark:text-rose-400' : 'text-slate-950 dark:text-white' }}">
                    {{ $selectedPeriod->planning_deadline ? $selectedPeriod->planning_deadline->format('d/m/Y H:i') . ' WIB' : 'Belum ditetapkan batas kunci' }}
                </p>
            </div>
            <div>
                <p class="font-semibold text-slate-600 dark:text-slate-400">Tenggat Fase Monitoring (Tahap 6 TW-{{ $selectedPeriod->active_quarter }})</p>
                <p class="mt-0.5 font-mono font-bold {{ $selectedPeriod->isMonitoringDeadlinePassed() ? 'text-rose-700 dark:text-rose-400' : 'text-slate-950 dark:text-white' }}">
                    {{ $selectedPeriod->monitoring_deadline ? $selectedPeriod->monitoring_deadline->format('d/m/Y H:i') . ' WIB' : 'Belum ditetapkan batas kunci' }}
                </p>
            </div>
        </section>

        @if (! $isAdmin && ($draftCount ?? 0) > 0 && $selectedPeriod->isOpen())
            <section data-corp-section class="flex flex-col gap-3 rounded-md border-l-4 border-[#0B2D48] bg-white px-5 py-4 ring-1 ring-slate-200 dark:border-teal-400 dark:bg-[#0F1824] dark:ring-slate-800 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="draf-unit-heading">
                <div>
                    <h2 id="draf-unit-heading" class="text-sm font-bold text-slate-950 dark:text-white">
                        Draf Risiko Belum Dikirim ke Admin ({{ $draftCount }} Entri)
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-700 dark:text-slate-300">
                        Terdapat <strong>{{ $draftCount }}</strong> entri risiko yang tersimpan sebagai draf di Buku Unit dan belum dikirim ke Admin untuk divalidasi.
                    </p>
                </div>
                <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'review_status' => Risk::REVIEW_DRAFT]) }}" class="inline-flex min-h-[2.75rem] shrink-0 items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                    Buka &amp; Kirim ke Admin
                </a>
            </section>
        @endif

        @if ($pendingReviewCount > 0 || $pendingUnlockCount > 0)
            <section data-corp-section class="flex flex-col gap-3 rounded-md border-l-4 border-amber-600 bg-white px-5 py-4 ring-1 ring-slate-200 dark:border-amber-400 dark:bg-[#0F1824] dark:ring-slate-800 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="antrean-konsultasi">
                <div>
                    <h2 id="antrean-konsultasi" class="text-sm font-bold text-slate-950 dark:text-white">
                        {{ $isAdmin ? 'Antrean Validasi Admin & Permohonan Buka Kunci Unit' : 'Tindak Lanjut Evaluasi Validasi Admin' }}
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-700 dark:text-slate-300">
                        @if ($isAdmin)
                            Terdapat <strong>{{ $pendingReviewCount }}</strong> entri menunggu Validasi Admin dan <strong>{{ $pendingUnlockCount }}</strong> permohonan buka kunci tenggat waktu.
                        @else
                            Terdapat <strong>{{ $pendingReviewCount }}</strong> entri risiko unit Anda yang berstatus Perlu Revisi atau Ditolak oleh Admin.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($pendingReviewCount > 0)
                        <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'review_status' => $isAdmin ? 'pending' : Risk::REVIEW_REVISION]) }}" class="inline-flex min-h-[2.75rem] shrink-0 items-center justify-center rounded-md bg-[#084B66] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0B2D48] dark:bg-teal-700 dark:hover:bg-teal-600">
                            {{ $isAdmin ? 'Tinjau Risiko (' . $pendingReviewCount . ')' : 'Perbaiki Revisi (' . $pendingReviewCount . ')' }}
                        </a>
                    @endif
                    @if ($isAdmin && $pendingUnlockCount > 0)
                        <a href="{{ route('admin.governance.index', ['tab' => 'periods']) }}" class="inline-flex min-h-[2.75rem] shrink-0 items-center justify-center rounded-md border border-amber-600 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-950 hover:bg-amber-100 dark:border-amber-500 dark:bg-amber-950/50 dark:text-amber-200">
                            Permohonan Unlock ({{ $pendingUnlockCount }})
                        </a>
                    @endif
                </div>
            </section>
        @endif

        {{-- TINGKAT HIERARKI 1: PITA IKHTISAR EKSEKUTIF --}}
        <section data-corp-section aria-labelledby="postur-utama-heading" class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]">
            <h2 id="postur-utama-heading" class="sr-only">Postur Utama Eksposur Risiko</h2>

            <div class="border-b border-slate-800 bg-[#083A52] px-5 py-4 text-white dark:border-slate-800 dark:bg-[#132235] sm:px-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-teal-300">
                            Trajektori Penurunan Skor Rata-Rata Periode {{ $selectedPeriod->year }} (Skala 1-25)
                        </p>
                        <p class="mt-0.5 text-xs text-slate-200">
                            Perbandingan nilai Inherent Risk, Residual Risk, hingga Skor Risk After Mitigation pada {{ $totalRisks }} entri.
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-6">
                        <div class="border-l-2 border-slate-400/50 pl-3">
                            <dt class="text-[11px] font-medium text-slate-300">1. Score Inherent Risk</dt>
                            <dd class="mt-0.5 font-mono text-xl font-bold text-white">{{ number_format($avgInherent, 1) }}</dd>
                        </div>
                        <div class="border-l-2 border-teal-400 pl-3">
                            <dt class="text-[11px] font-medium text-slate-200">2. Score Residual Risk</dt>
                            <dd class="mt-0.5 font-mono text-xl font-bold text-teal-200">{{ number_format($avgResidual, 1) }}</dd>
                        </div>
                        <div class="border-l-2 border-emerald-400 pl-3">
                            <dt class="text-[11px] font-medium text-slate-200">3. Skor After Mitigation</dt>
                            <dd class="mt-0.5 font-mono text-xl font-bold text-emerald-200">{{ number_format($avgTarget, 1) }}</dd>
                        </div>
                        <div class="border-l-2 border-white/30 pl-3">
                            <dt class="text-[11px] font-medium text-slate-300">Reduksi Target</dt>
                            <dd class="mt-0.5 font-mono text-xl font-bold text-white">{{ $reductionPct }}%</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div data-corp-stagger class="grid grid-cols-1 divide-y divide-slate-200 dark:divide-slate-800 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                <article data-corp-item class="flex flex-col justify-between p-5 sm:border-b sm:border-r sm:border-slate-200 dark:sm:border-slate-800 lg:border-b-0 lg:border-r-0">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Penyelesaian Mitigasi</p>
                        <p class="mt-2 font-mono text-3xl font-bold tracking-tight text-slate-950 dark:text-white">
                            {{ $completedRisks }}<span class="text-lg font-medium text-slate-500 dark:text-slate-400">/{{ $totalRisks }}</span>
                        </p>
                        <p class="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">
                            Rencana perlakuan risiko yang berstatus Selesai Dilaksanakan pada evaluasi monitoring.
                        </p>
                    </div>
                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'view_tab' => 'monitoring']) }}" class="mt-4 inline-flex min-h-[2.75rem] items-center text-xs font-semibold text-[#084B66] underline underline-offset-4 hover:text-[#0F766E] dark:text-teal-300">
                        Buka tabel Gantt 12 bulan
                    </a>
                </article>

                <article data-corp-item class="flex flex-col justify-between p-5 sm:border-b sm:border-slate-200 dark:sm:border-slate-800 lg:border-b-0">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">Di luar appetite</p>
                        <p class="mt-2 font-mono text-3xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $outsideAppetiteRisks }}</p>
                        <p class="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">
                            Eksposur residual pada zona <strong>Me</strong> atau <strong>H</strong> di atas batas <span class="font-mono">SK-6/DKU.MBU/10/2023</span>.
                        </p>
                    </div>
                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'appetite' => 'outside']) }}" class="mt-4 inline-flex min-h-[2.75rem] items-center text-xs font-semibold text-[#084B66] underline underline-offset-4 hover:text-[#0F766E] dark:text-teal-300">
                        Tampilkan zona luar appetite
                    </a>
                </article>

                <article data-corp-item class="flex flex-col justify-between p-5 sm:border-r sm:border-slate-200 dark:sm:border-slate-800 lg:border-r-0">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">Skor Tinggi &amp; Ekstrem</p>
                        <p class="mt-2 font-mono text-3xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $highRisks }}</p>
                        <p class="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">
                            Risiko residual bernilai 10-25 yang menuntut eskalasi manajemen senior atau protokol segera.
                        </p>
                    </div>
                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}" class="mt-4 inline-flex min-h-[2.75rem] items-center text-xs font-semibold text-[#084B66] underline underline-offset-4 hover:text-[#0F766E] dark:text-teal-300">
                        Tinjau pengendalian
                    </a>
                </article>

                <article data-corp-item class="flex flex-col justify-between p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Melewati Jadwal Target</p>
                        <p data-count-up="{{ $overdueRisks }}" class="mt-2 font-mono text-3xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $overdueRisks }}</p>
                        <p class="mt-2 text-xs leading-5 text-slate-600 dark:text-slate-300">
                            Batas penyelesaian mitigasi atau tanggal tinjauan berikutnya telah melewati hari ini.
                        </p>
                    </div>
                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'monitoring' => 'overdue']) }}" class="mt-4 inline-flex min-h-[2.75rem] items-center text-xs font-semibold text-[#084B66] underline underline-offset-4 hover:text-[#0F766E] dark:text-teal-300">
                        Periksa jadwal terlambat
                    </a>
                </article>
            </div>
        </section>

        {{-- TINGKAT HIERARKI 2: BELAHAN ANALITIK ASIMETRIS 7:5 --}}
        <section class="grid gap-6 lg:grid-cols-12" x-data="{ stage: 'residual' }">
            <article data-corp-section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] lg:col-span-7 sm:p-6">
                <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Matriks Evaluasi SK-6/DKU.MBU/10/2023</p>
                        <h2 class="mt-0.5 text-lg font-bold text-slate-950 dark:text-white">Peta Risiko 5x5 &amp; Garis Batas Risk Appetite</h2>
                    </div>
                    <div role="tablist" aria-label="Tahap peta risiko" class="inline-flex self-start rounded-md border border-slate-300 bg-slate-100 p-0.5 dark:border-slate-700 dark:bg-slate-900 sm:self-auto">
                        <button type="button" role="tab" :aria-selected="(stage === 'inherent').toString()" @click="stage = 'inherent'" :class="stage === 'inherent' ? 'bg-white text-slate-950 shadow-sm dark:bg-[#084B66] dark:text-white' : 'text-slate-700 dark:text-slate-300'" class="min-h-[2.25rem] rounded px-3 py-1 text-xs font-semibold transition-colors">
                            Inheren
                        </button>
                        <button type="button" role="tab" :aria-selected="(stage === 'residual').toString()" @click="stage = 'residual'" :class="stage === 'residual' ? 'bg-white text-slate-950 shadow-sm dark:bg-[#084B66] dark:text-white' : 'text-slate-700 dark:text-slate-300'" class="min-h-[2.25rem] rounded px-3 py-1 text-xs font-semibold transition-colors">
                            Residual
                        </button>
                        <button type="button" role="tab" :aria-selected="(stage === 'target').toString()" @click="stage = 'target'" :class="stage === 'target' ? 'bg-white text-slate-950 shadow-sm dark:bg-[#084B66] dark:text-white' : 'text-slate-700 dark:text-slate-300'" class="min-h-[2.25rem] rounded px-3 py-1 text-xs font-semibold transition-colors">
                            After Mitigation
                        </button>
                    </div>
                </div>

                @foreach ([
                    ['inherent', 'li', 'ii', 'Tahap 1: Score Inherent Risk (Sebelum Pengendalian)'],
                    ['residual', 'lr', 'ir', 'Tahap 2: Score Residual Risk (Setelah Existing Control)'],
                    ['target', 'target_likelihood', 'target_impact', 'Tahap 3: Skor Risk After Mitigation'],
                ] as [$stageKey, $lProp, $iProp, $stageTitle])
                    <div x-show="stage === '{{ $stageKey }}'" x-cloak class="mt-4">
                        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $stageTitle }}</span>
                            <span class="text-slate-600 dark:text-slate-400">Klik sel untuk memfilter Buku Unit</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[29rem] border-collapse text-center text-xs">
                                <thead>
                                    <tr>
                                        <th class="w-24 border border-slate-300 bg-slate-100 p-2 text-left font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-200">
                                            Prob \ Impact
                                        </th>
                                        @foreach (range(1, 5) as $impact)
                                            <th class="border border-slate-300 bg-slate-100 p-2 font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-200">
                                                <div class="font-mono">I={{ $impact }}</div>
                                                <div class="text-[11px] font-normal text-slate-600 dark:text-slate-300">{{ Risk::IMPACT_SHORT[$impact] }}</div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (range(5, 1) as $likelihood)
                                        <tr>
                                            <th class="border border-slate-300 bg-slate-100 p-2 text-left font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-200">
                                                <div class="font-mono">P={{ $likelihood }}</div>
                                                <div class="text-[11px] font-normal text-slate-600 dark:text-slate-300">{{ Risk::LIKELIHOOD_SHORT[$likelihood] }}</div>
                                            </th>
                                            @foreach (range(1, 5) as $impact)
                                                @php
                                                    $score = $likelihood * $impact;
                                                    [$lvlName, $bgHex, $fgHex] = Risk::level($score);
                                                    $code = Risk::matrixCode($likelihood, $impact);
                                                    $edges = Risk::appetiteBoundaryEdges($likelihood, $impact);
                                                    $count = $allRisks->filter(fn (Risk $item) => (int) $item->$lProp === $likelihood && (int) $item->$iProp === $impact)->count();
                                                @endphp
                                                <td @class([
                                                    'border border-slate-300/80 p-0 align-middle dark:border-slate-800',
                                                    'appetite-edge-top' => $edges['top'],
                                                    'appetite-edge-right' => $edges['right'],
                                                ]) style="background-color: {{ $bgHex }}; color: {{ $fgHex }};">
                                                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'cell_l' => $likelihood, 'cell_i' => $impact, 'map_stage' => $stageKey]) }}"
                                                       class="flex min-h-[3.5rem] flex-col items-center justify-center px-1.5 py-2 transition-colors hover:bg-slate-950/10"
                                                       aria-label="Sel {{ $code }} skor {{ $score }}, {{ $count }} risiko">
                                                        <span class="font-mono text-xs font-bold">{{ $code }} {{ $score }}</span>
                                                        <span class="mt-0.5 rounded px-1.5 py-0.5 text-[11px] font-bold {{ $count > 0 ? 'bg-slate-950/15' : 'opacity-75' }}">
                                                            {{ $count }} risiko
                                                        </span>
                                                    </a>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3 text-xs text-slate-700 dark:border-slate-800 dark:text-slate-300">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-slate-500" style="background:#86efac"></span>Rendah (1-4 · L)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-slate-500" style="background:#fde047"></span>Moderat (5-9 · Mi)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-slate-500" style="background:#fdba74"></span>Tinggi (10-15 · Me)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-slate-500" style="background:#fca5a5"></span>Ekstrem (16-25 · H)</span>
                    </div>
                    <span class="inline-flex items-center gap-2 font-semibold text-rose-800 dark:text-rose-300">
                        <span class="inline-block w-6 border-t-[3px] border-dashed border-rose-700 dark:border-rose-400"></span>
                        Batas Risk Appetite
                    </span>
                </div>
            </article>

            <div class="space-y-6 lg:col-span-5">
                <article data-corp-section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6">
                    <div class="flex items-baseline justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                        <div>
                            <h2 class="text-base font-bold text-slate-950 dark:text-white">Distribusi Tingkat Risiko Residual</h2>
                            <p class="text-xs text-slate-600 dark:text-slate-400">Komposisi berdasarkan skala penilaian 1-25</p>
                        </div>
                        <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300">{{ $totalRisks }} entri</span>
                    </div>

                    <div class="mt-4 space-y-3.5">
                        @foreach ($levels as $level => $count)
                            @php
                                $pct = $totalRisks > 0 ? round(($count / $totalRisks) * 100) : 0;
                                $barColor = match ($level) {
                                    'Rendah' => '#16a34a',
                                    'Moderat' => '#ca8a04',
                                    'Tinggi' => '#ea580c',
                                    default => '#dc2626',
                                };
                            @endphp
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    <span>{{ $level }}</span>
                                    <span class="font-mono">{{ $count }} ({{ $pct }}%)</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-sm bg-slate-200 dark:bg-slate-800">
                                    <div data-corp-bar class="h-full rounded-sm" style="width: {{ $pct }}%; background-color: {{ $barColor }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>

                {{-- Bagian F.4: Tombol "Semua" memperluas seluruh daftar risiko unit langsung di panel ini --}}
                <article data-corp-section
                         x-data="{ showAllWatchlist: false }"
                         class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6">
                    <div class="flex items-baseline justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
                        <div>
                            <h2 class="text-base font-bold text-slate-950 dark:text-white">Daftar Pantau Eksposur Tertinggi</h2>
                            <p class="text-xs text-slate-600 dark:text-slate-400" x-text="showAllWatchlist ? 'Menampilkan seluruh {{ $rankedRisks->count() }} risiko terurut skor tertinggi' : '{{ $isAdmin ? 'Lima skor residual tertinggi lintas unit' : 'Lima skor residual tertinggi unit Anda' }}'"></p>
                        </div>
                        @if ($rankedRisks->count() > 0)
                            <button type="button"
                                    @click="showAllWatchlist = !showAllWatchlist"
                                    :aria-expanded="showAllWatchlist.toString()"
                                    class="inline-flex min-h-[2.25rem] items-center rounded border border-slate-300 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-[#084B66] hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-teal-300">
                                <span x-show="!showAllWatchlist">Semua ({{ $rankedRisks->count() }})</span>
                                <span x-show="showAllWatchlist" x-cloak>Ringkas (5)</span>
                            </button>
                        @endif
                    </div>

                    <div class="mt-3 divide-y divide-slate-200 dark:divide-slate-800" :class="showAllWatchlist ? 'max-h-[28rem] overflow-y-auto pr-1' : ''">
                        @forelse ($rankedRisks as $wIdx => $risk)
                            @php [$level, $bgHex, $fgHex] = Risk::level($risk->residual_score); @endphp
                            <div @if ($wIdx >= 5) x-show="showAllWatchlist" x-cloak @endif class="flex items-start gap-3 py-3 first:pt-1 last:pb-0">
                                <span class="mt-0.5 inline-flex h-8 w-11 shrink-0 items-center justify-center rounded border border-slate-400/60 font-mono text-xs font-bold" style="background-color: {{ $bgHex }}; color: {{ $fgHex }}">
                                    {{ Risk::matrixCode((int) $risk->lr, (int) $risk->ir) }} {{ $risk->residual_score }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}#row-{{ $risk->code }}" class="font-mono text-xs font-bold text-slate-950 hover:underline dark:text-white">
                                            {{ $risk->code }}
                                        </a>
                                        <span class="text-[11px] font-medium text-slate-600 dark:text-slate-400">{{ $level }}</span>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-200">{{ $risk->event }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-slate-600 dark:text-slate-400">{{ $risk->riskUnit?->name ?? '-' }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center">
                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Daftar pantau masih kosong</p>
                                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                    {{ $isAdmin ? 'Data akan muncul setelah unit kerja mencatat risiko pada periode ini.' : 'Catat identifikasi risiko unit Anda untuk memantau prioritas eksposur.' }}
                                </p>
                            </div>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        {{-- BUKU UNIT ENTRI TERBARU --}}
        <section data-corp-section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="entri-terbaru">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <div>
                    <h2 id="entri-terbaru" class="text-base font-bold text-slate-950 dark:text-white">
                        {{ $isAdmin ? 'Buku Unit Terbaru Lintas Unit Kerja' : 'Buku Unit Risiko Terbaru Anda' }}
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        {{ $isAdmin ? 'Menampilkan enam entri terbaru periode ' . $selectedPeriod->year . '.' : 'Menampilkan entri milik ' . (auth()->user()->riskUnit?->name ?? auth()->user()->name) . ' (data unit lain terisolasi).' }}
                    </p>
                </div>
                <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800">
                    Kelola Buku Unit
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-100 text-xs font-bold uppercase tracking-wider text-slate-700 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3">Kode &amp; KR</th>
                            <th class="px-4 py-3">Unit Kerja</th>
                            <th class="px-4 py-3">Sasaran (SS / SK) &amp; Peristiwa Risiko</th>
                            <th class="px-4 py-3">Inheren &rarr; Residual &rarr; After Mitigation</th>
                            <th class="px-4 py-3">Status &amp; Realisasi</th>
                            <th class="px-5 py-3">Status Kirim &amp; Validasi Admin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($recentRisks as $risk)
                            @php [$resLvl, $resBg, $resFg] = Risk::level($risk->residual_score); @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-slate-950 dark:text-white">
                                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}#row-{{ $risk->code }}" class="hover:underline">{{ $risk->code }}</a>
                                    <span class="block font-sans text-[11px] font-normal text-slate-600 dark:text-slate-400">{{ $risk->category_code }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    {{ $risk->riskUnit?->name ?? $risk->user->name }}
                                </td>
                                <td class="max-w-sm px-4 py-3 text-xs text-slate-800 dark:text-slate-200">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded border border-teal-300 bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200">{{ $risk->ssDropdownLabel() }}</span>
                                        <span class="rounded border border-slate-300 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">{{ $risk->sk_code ?: $risk->objective_code ?: '-' }}</span>
                                    </div>
                                    <p class="mt-1">{{ \Illuminate\Support\Str::limit($risk->event, 85) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                    <span class="text-slate-600 dark:text-slate-400">{{ $risk->inherent_score }}</span>
                                    <span class="mx-1 text-slate-400">&rarr;</span>
                                    <span class="inline-block rounded border border-slate-400/60 px-2 py-0.5 font-bold" style="background-color:{{ $resBg }};color:{{ $resFg }}">{{ $risk->residual_score }} {{ $resLvl }}</span>
                                    <span class="mx-1 text-slate-400">&rarr;</span>
                                    <span class="font-bold text-[#0F766E] dark:text-teal-300">{{ $risk->target_score }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    {{ $risk->status ?? Risk::STATUS_NOT_STARTED }} ({{ $risk->realization_pct ?? 0 }}%)
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $risk->isDraft() ? 'Draf (Belum Dikirim)' : $risk->review_status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Belum ada risiko tercatat pada periode {{ $selectedPeriod->year }}</p>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $isAdmin ? 'Belum ada entri yang dikirim oleh akun unit kerja pada tahun ini.' : 'Mulai catat identifikasi risiko pertama unit Anda pada periode aktif.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
