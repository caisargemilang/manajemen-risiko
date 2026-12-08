@php
    use App\Models\RiskObjective;
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Otoritas Administrator Sistem Risiko</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Pusat Kendali Periode, Sasaran (SS/SK) &amp; Kategori Risiko</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Kelola siklus tahunan (Open/Close), tenggat Fase Perencanaan &amp; Monitoring, permohonan buka kunci, Master Sasaran SS 01 s/d SS 08 &amp; SK, serta Kategori Risiko (KR) dinamis.</p>
            </div>
            <a href="{{ route('admin.audit-trail.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                Buka Audit Trail Unit
            </a>
        </div>
    </x-slot>

    <div x-data="{ tab: @js($activeTab), deleteModal: { open: false, kind: '', label: '', url: '' } }"
         @pageshow.window="deleteModal.open = false"
         @pagehide.window="deleteModal.open = false"
         @keydown.escape.window="if (deleteModal.open) deleteModal.open = false"
         class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('ok'))
            <div class="rounded-md border border-teal-300 bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-950 dark:border-teal-700 dark:bg-teal-950/50 dark:text-teal-100" role="status">
                {{ session('ok') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Navigasi Tab Master Tata Kelola --}}
        <div role="tablist" aria-label="Modul tata kelola admin" class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <button type="button" role="tab" :aria-selected="(tab === 'periods').toString()" @click="tab = 'periods'"
                    :class="tab === 'periods' ? 'bg-[#0B2D48] text-white dark:bg-teal-700' : 'border border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                    class="inline-flex min-h-[2.75rem] items-center rounded-md px-4 py-2 text-xs font-semibold transition-colors">
                1. Periode Tahunan, Tenggat &amp; Buka Kunci ({{ $unlockRequests->where('status', 'pending')->count() }})
            </button>
            <button type="button" role="tab" :aria-selected="(tab === 'objectives').toString()" @click="tab = 'objectives'"
                    :class="tab === 'objectives' ? 'bg-[#0B2D48] text-white dark:bg-teal-700' : 'border border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                    class="inline-flex min-h-[2.75rem] items-center rounded-md px-4 py-2 text-xs font-semibold transition-colors">
                2. Master Sasaran Strategis (SS) &amp; Sasaran Kinerja (SK)
            </button>
            <button type="button" role="tab" :aria-selected="(tab === 'categories').toString()" @click="tab = 'categories'"
                    :class="tab === 'categories' ? 'bg-[#0B2D48] text-white dark:bg-teal-700' : 'border border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                    class="inline-flex min-h-[2.75rem] items-center rounded-md px-4 py-2 text-xs font-semibold transition-colors">
                3. Master Kategori Risiko Dinamis ({{ $categories->count() }} KR)
            </button>
        </div>

        {{-- TAB 1: PERIODE TAHUNAN, DEADLINE, & PERMOHONAN BUKA KUNCI --}}
        <div x-show="tab === 'periods'" class="space-y-6">
            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="add-period-heading">
                <h2 id="add-period-heading" class="text-base font-bold text-slate-950 dark:text-white">Buka Tahun Anggaran / Periode Baru</h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Tambahkan periode tahunan baru (misal 2027, 2028) beserta fase aktif dan batas waktu penguncian otomatis.</p>

                <form method="POST" action="{{ route('admin.governance.periods.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    <div>
                        <label for="p_year" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Tahun Periode <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="p_year" type="number" min="2020" max="2099" name="year" value="{{ old('year', (int) date('Y') + 1) }}" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="p_name" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Nama Siklus Periode <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="p_name" name="name" value="{{ old('name', 'Periode Tahun Anggaran ' . ((int) date('Y') + 1)) }}" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="p_status" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Status Sesi</label>
                        <select id="p_status" name="status" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="open">Buka (Open)</option>
                            <option value="closed">Kunci / Arsip (Closed)</option>
                        </select>
                    </div>
                    <div>
                        <label for="p_phase" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Fase Pengisian Aktif</label>
                        <select id="p_phase" name="active_phase" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="planning">Fase Perencanaan (Tahap 1 s/d 5)</option>
                            <option value="monitoring">Fase Monitoring (Tahap 6, Tahap 1-5 Read-Only)</option>
                        </select>
                    </div>
                    <div>
                        <label for="p_quarter" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Triwulan Aktif</label>
                        <select id="p_quarter" name="active_quarter" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            @foreach ([1, 2, 3, 4] as $q)
                                <option value="{{ $q }}">Triwulan {{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="p_plan_dl" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Tenggat Fase Perencanaan (Tahap 1-5)</label>
                        <input id="p_plan_dl" type="datetime-local" name="planning_deadline" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="p_mon_dl" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Tenggat Fase Monitoring (Tahap 6)</label>
                        <input id="p_mon_dl" type="datetime-local" name="monitoring_deadline" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex min-h-[2.75rem] items-center gap-2 text-xs font-semibold text-slate-800 dark:text-slate-200">
                            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-[#0F766E]">
                            <span>Jadikan Periode Default Aktif</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <x-primary-button>Simpan Periode Baru</x-primary-button>
                    </div>
                </form>
            </section>

            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="manage-periods-heading">
                <h2 id="manage-periods-heading" class="text-base font-bold text-slate-950 dark:text-white">Kontrol Real-Time Periode &amp; Tenggat Waktu</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($periods as $period)
                        <div class="rounded-md border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-[#0B2D48] px-2.5 py-1 font-mono text-sm font-bold text-white dark:bg-teal-700">{{ $period->year }}</span>
                                    <span class="text-sm font-bold text-slate-950 dark:text-white">{{ $period->name }}</span>
                                    @if ($period->is_active)
                                        <span class="rounded border border-teal-400 bg-teal-50 px-2 py-0.5 text-[11px] font-bold text-teal-950 dark:bg-teal-950/60 dark:text-teal-200">Periode Default</span>
                                    @endif
                                    <span class="rounded border px-2 py-0.5 text-[11px] font-bold {{ $period->isOpen() ? 'border-emerald-400 bg-emerald-50 text-emerald-950 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-rose-300 bg-rose-50 text-rose-950 dark:bg-rose-950/50 dark:text-rose-200' }}">
                                        {{ $period->isOpen() ? 'OPEN (Terbuka)' : 'CLOSED (Terkunci / Arsip)' }}
                                    </span>
                                    <span class="font-mono text-xs text-slate-600 dark:text-slate-300">{{ $period->risks_count }} risiko</span>
                                </div>

                                <form method="POST" action="{{ route('admin.governance.periods.toggle', $period) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md px-3.5 py-2 text-xs font-semibold text-white {{ $period->isOpen() ? 'bg-rose-700 hover:bg-rose-800' : 'bg-[#0F766E] hover:bg-teal-800' }}">
                                        {{ $period->isOpen() ? 'Kunci Sesi Sekarang (Lock/Close)' : 'Buka Sesi Sekarang (Open)' }}
                                    </button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('admin.governance.periods.update', $period) }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $period->name }}">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Status</label>
                                    <select name="status" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        <option value="open" @selected($period->status === 'open')>Open (Buka)</option>
                                        <option value="closed" @selected($period->status === 'closed')>Closed (Kunci)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Fase Aktif</label>
                                    <select name="active_phase" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        <option value="planning" @selected($period->active_phase === 'planning')>Perencanaan (Tahap 1-5)</option>
                                        <option value="monitoring" @selected($period->active_phase === 'monitoring')>Monitoring (Tahap 6)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Triwulan</label>
                                    <select name="active_quarter" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        @foreach ([1, 2, 3, 4] as $q)
                                            <option value="{{ $q }}" @selected($period->active_quarter === $q)>Triwulan {{ $q }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Tenggat Perencanaan</label>
                                    <input type="datetime-local" name="planning_deadline" value="{{ $period->planning_deadline?->format('Y-m-d\TH:i') }}" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Tenggat Monitoring</label>
                                    <input type="datetime-local" name="monitoring_deadline" value="{{ $period->monitoring_deadline?->format('Y-m-d\TH:i') }}" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div class="flex items-end gap-2">
                                    <label class="inline-flex min-h-[2.75rem] items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        <input type="checkbox" name="is_active" value="1" @checked($period->is_active) class="h-4 w-4 rounded border-slate-300 text-[#0F766E]">
                                        <span>Default</span>
                                    </label>
                                    <button type="submit" class="inline-flex min-h-[2.75rem] flex-1 items-center justify-center rounded-md bg-[#0B2D48] px-3 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Antrean Permohonan Pembukaan Kunci (Request Unlock) dari Unit Kerja --}}
            <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="unlock-queue-heading">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <h2 id="unlock-queue-heading" class="text-base font-bold text-slate-950 dark:text-white">Permohonan Pembukaan Kunci (Request Unlock) dari Unit Kerja</h2>
                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Setujui permohonan apabila unit kerja melewati tenggat waktu dan membutuhkan jendela pengisian tambahan.</p>
                </div>

                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($unlockRequests as $req)
                        <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between sm:px-6">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-mono font-bold text-slate-900 dark:text-white">Periode {{ $req->riskPeriod->year }}</span>
                                    <span>·</span>
                                    <span class="font-semibold text-[#0F766E] dark:text-teal-300">{{ $req->riskUnit->name }}</span>
                                    <span>·</span>
                                    <span class="rounded border border-slate-300 px-2 py-0.5 font-semibold dark:border-slate-700">Fase {{ $req->phase === 'monitoring' ? 'Monitoring' : 'Perencanaan' }}</span>
                                    <span class="rounded px-2 py-0.5 font-bold {{ $req->status === 'approved' ? 'bg-teal-100 text-teal-950' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-950' : 'bg-amber-100 text-amber-950') }}">
                                        {{ strtoupper($req->status) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-700 dark:text-slate-300"><strong>Alasan Unit:</strong> {{ $req->reason }}</p>
                                @if ($req->unlocked_until)
                                    <p class="mt-0.5 font-mono text-[11px] text-teal-800 dark:text-teal-300">Terbuka hingga: {{ $req->unlocked_until->format('d/m/Y H:i') }} WIB</p>
                                @endif
                            </div>

                            @if ($req->status === 'pending')
                                <form method="POST" action="{{ route('admin.governance.unlock-requests.review', $req) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="admin_note" placeholder="Catatan Admin (opsional)" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    <select name="unlocked_hours" aria-label="Durasi buka kunci" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        <option value="24">24 Jam</option>
                                        <option value="48">48 Jam</option>
                                        <option value="72" selected>72 Jam (3 Hari)</option>
                                        <option value="168">7 Hari</option>
                                    </select>
                                    <button type="submit" name="status" value="approved" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0F766E] px-3.5 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                                        Setujui Buka Kunci
                                    </button>
                                    <button type="submit" name="status" value="rejected" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-rose-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                        Tolak
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-600 dark:text-slate-300">Belum ada permohonan buka kunci dari unit kerja.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- TAB 2: MASTER SASARAN STRATEGIS (SS 01..SS 08) & SASARAN KINERJA (SK) --}}
        <div x-show="tab === 'objectives'" x-cloak class="space-y-6">
            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="add-obj-heading">
                <h2 id="add-obj-heading" class="text-base font-bold text-slate-950 dark:text-white">Tambah Master Sasaran Strategis (SS) &amp; Sasaran Kinerja (SK)</h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Gunakan format berjenjang <strong>SS 01 s/d SS 08</strong> dan turunan <strong>SS01-SK01</strong> (tanpa kata ITPLN) selaras dengan Laporan Triwulan. Kolom 2C (Indikator) dan 2D (Program Kerja RKA) diisi teks bebas oleh unit.</p>

                <form method="POST" action="{{ route('admin.governance.objectives.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="obj_ss" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">2A. Kode Sasaran Strategis (SS) <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <select id="obj_ss" name="ss_code" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            @foreach (RiskObjective::SS_CATALOG as $ssKey => $ssLabel)
                                <option value="{{ $ssKey }}" @selected(old('ss_code') === $ssKey)>{{ $ssKey }} - {{ \Illuminate\Support\Str::limit($ssLabel, 68) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="obj_sk" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">2B. Kode Sasaran Kinerja (SK) <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="obj_sk" name="sk_code" value="{{ old('sk_code') }}" required maxlength="40" placeholder="Contoh: SS01-SK03" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="obj_name" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Uraian Sasaran Kinerja (SK) <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="obj_name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama sasaran kinerja selaras laporan triwulan" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="obj_kpi" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Saran Referensi Indikator Kinerja (2C) <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="obj_kpi" name="kpi_indicator" value="{{ old('kpi_indicator') }}" required maxlength="255" placeholder="Referensi ukuran keberhasilan (unit tetap bebas menyunting)" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="obj_unit" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Peruntukan Unit Kerja (Opsional)</label>
                        <select id="obj_unit" name="risk_unit_id" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">Lintas Unit / Seluruh Unit Kerja ITPLN</option>
                            @foreach ($riskUnits as $ru)
                                <option value="{{ $ru->id }}" @selected((string) old('risk_unit_id') === (string) $ru->id)>{{ $ru->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <x-primary-button>Simpan Master Sasaran SS/SK</x-primary-button>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-950 dark:text-white">Daftar Master Sasaran SS 01 s/d SS 08 &amp; SK ({{ $objectives->count() }} Aktif / {{ $allObjectives->count() }} Total)</h2>
                </div>
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($allObjectives as $obj)
                        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-[#0B2D48] px-2 py-0.5 font-mono text-xs font-bold text-white dark:bg-teal-700">{{ $obj->ss_code ?: 'SS 01' }}</span>
                                    <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">{{ $obj->sk_code ?: $obj->code }}</span>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $obj->riskUnit?->name ?? 'Seluruh Unit Kerja' }}</span>
                                    <span class="font-mono text-xs text-slate-600 dark:text-slate-400">({{ $obj->risks_count }} risiko)</span>
                                    <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $obj->is_active ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' : 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $obj->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-950 dark:text-white">{{ $obj->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-700 dark:text-slate-300"><strong>Saran Indikator (2C):</strong> {{ $obj->kpi_indicator }}</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.governance.objectives.update', $obj) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="toggle_only" value="1">
                                    <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        {{ $obj->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($obj->risks_count === 0)
                                    <button type="button"
                                            @click="deleteModal = { open: true, kind: 'Master Sasaran', label: @js(($obj->sk_code ?: $obj->code) . ' - ' . $obj->name), url: @js(route('admin.governance.objectives.destroy', $obj)) }"
                                            class="inline-flex min-h-[2.75rem] items-center rounded-md border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- TAB 3: MASTER KATEGORI RISIKO DINAMIS (KR) --}}
        <div x-show="tab === 'categories'" x-cloak class="space-y-6">
            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6">
                <h2 class="text-base font-bold text-slate-950 dark:text-white">Tambah Kategori Risiko Baru (Dinamis Tanpa Hardcode)</h2>
                <form method="POST" action="{{ route('admin.governance.categories.store') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                    @csrf
                    <div>
                        <label for="cat_code" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Kode Kategori <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="cat_code" name="code" required maxlength="20" placeholder="Contoh: KR-11" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cat_name" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Nama Kategori Risiko <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <div class="mt-1 flex gap-2">
                            <input id="cat_name" name="name" required maxlength="255" placeholder="Contoh: Transisi Energi & Proyek Strategis" class="min-h-[2.75rem] flex-1 rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <x-primary-button>Tambah KR</x-primary-button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                            <tr>
                                <th class="px-5 py-3">Kode KR</th>
                                <th class="px-4 py-3">Nama Kategori Risiko</th>
                                <th class="px-4 py-3">Jumlah Risiko</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-5 py-3">Perbarui</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="px-5 py-3 font-mono font-bold text-slate-900 dark:text-white">{{ $cat->code }}</td>
                                    <td class="px-4 py-3" colspan="4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('admin.governance.categories.update', $cat) }}" class="grid flex-1 items-center gap-2 sm:grid-cols-[1fr_6rem_8rem_auto]">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="code" value="{{ $cat->code }}">
                                                <input name="name" value="{{ $cat->name }}" required class="min-h-[2.75rem] rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                <span class="font-mono text-xs text-slate-600 dark:text-slate-300">{{ $cat->risks_count }} entri</span>
                                                <select name="is_active" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                    <option value="1" @selected($cat->is_active)>Aktif</option>
                                                    <option value="0" @selected(! $cat->is_active)>Nonaktif</option>
                                                </select>
                                                <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                    Simpan
                                                </button>
                                            </form>
                                            @if ($cat->risks_count === 0)
                                                <button type="button"
                                                        @click="deleteModal = { open: true, kind: 'Kategori Risiko', label: @js($cat->code . ' - ' . $cat->name), url: @js(route('admin.governance.categories.destroy', $cat)) }"
                                                        class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-rose-300 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Modal Konfirmasi Hapus Permanen Master Data --}}
        <template x-if="deleteModal.open">
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-gov-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]"
                 @click.self="deleteModal.open = false">
                <div class="w-full max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <h2 id="delete-gov-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                        Konfirmasi Hapus Permanen <span x-text="deleteModal.kind"></span>
                    </h2>
                    <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                        Anda yakin ingin menghapus data berikut secara permanen dari master sistem?
                    </p>
                    <p class="mt-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" x-text="deleteModal.label"></p>
                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <button type="button" @click="deleteModal.open = false" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            Batalkan
                        </button>
                        <form method="POST" :action="deleteModal.url">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                Ya, Hapus Permanen
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
