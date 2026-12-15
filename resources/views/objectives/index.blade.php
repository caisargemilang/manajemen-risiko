<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Referensi RKA &amp; Renstra · Periode {{ $selectedPeriod->year }}</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Daftar Sasaran Strategis (SS) &amp; Sasaran Kinerja (SK)</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                    {{ $isAdmin ? 'Daftar 8 Sasaran Strategis resmi ITPLN 2026-2030 (sumber RKA 2026 / persiapan integrasi API Triwulan).' : 'Referensi 8 Sasaran Strategis dan daftar Sasaran Kinerja (SK) milik ' . ($unit?->name ?? auth()->user()->name) . ' beserta status ketersediaan 1 SK per risiko.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('objectives.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="obj_period" class="sr-only">Pilih Periode</label>
                    <select id="obj_period" name="period_year" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white pr-8 font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($periods as $p)
                            <option value="{{ $p->year }}" @selected($p->id === $selectedPeriod->id)>Periode {{ $p->year }}</option>
                        @endforeach
                    </select>
                </form>
                @unless ($isAdmin)
                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}#form-risiko" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0F766E] px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                        + Isi Risiko Unit
                    </a>
                @endunless
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- 8 Sasaran Strategis Resmi (SS-01 s/d SS-08) --}}
        <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="ss-catalog-heading">
            <div class="border-b border-slate-200 pb-3 dark:border-slate-800">
                <h2 id="ss-catalog-heading" class="text-base font-bold text-slate-950 dark:text-white">8 Sasaran Strategis (SS-01 s/d SS-08) ITPLN 2026-2030</h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Sumber sementara dari dokumen resmi Risk Register &amp; RKA 2026 dan disiapkan untuk sinkronisasi otomatis API Triwulan.</p>
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($ssCatalog as $ssCode => $ss)
                    <div class="rounded-md border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-900/70">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-[#0B2D48] px-2 py-0.5 font-mono text-xs font-bold text-white dark:bg-teal-700">{{ $ssCode }}</span>
                            <h3 class="text-xs font-bold text-slate-950 dark:text-white">{{ $ss['short_name'] }}</h3>
                        </div>
                        <p class="mt-1.5 text-xs leading-5 text-slate-700 dark:text-slate-300">{{ $ss['full_name'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Daftar SK Unit Kerja (Hanya Baca) --}}
        @unless ($isAdmin)
            <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="sk-list-heading">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 id="sk-list-heading" class="text-base font-bold text-slate-950 dark:text-white">
                            Daftar Sasaran Kinerja (SK) {{ $unit?->code ?? 'Unit' }} ({{ $totalObjectives - $usedCount }} Tersedia / {{ $totalObjectives }} Total)
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Setiap SK hanya dapat dipilih pada 1 entri risiko dalam periode {{ $selectedPeriod->year }}. SK yang berstatus <strong>Sudah Dipakai</strong> otomatis disembunyikan saat membuat risiko baru.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('objectives.index') }}" class="grid gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800 sm:grid-cols-4 sm:px-6">
                    <input type="hidden" name="period_year" value="{{ $selectedPeriod->year }}">
                    <div class="sm:col-span-2">
                        <label for="sk_q" class="sr-only">Cari SK atau Program Kerja</label>
                        <input id="sk_q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari kode SK, uraian sasaran, atau program kerja..." class="min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="sk_ss" class="sr-only">Filter Sasaran Strategis</label>
                        <select id="sk_ss" name="ss_code" class="min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">Semua SS (SS-01 s/d SS-08)</option>
                            @foreach ($ssCatalog as $ssCode => $ss)
                                <option value="{{ $ssCode }}" @selected($selectedSs === $ssCode)>{{ $ssCode }} - {{ $ss['short_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex min-h-[2.75rem] flex-1 items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                            Filter
                        </button>
                        @if ($selectedSs !== '' || $searchQuery !== '')
                            <a href="{{ route('objectives.index', ['period_year' => $selectedPeriod->year]) }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[56rem] text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-100 font-bold uppercase tracking-wider text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                            <tr>
                                <th class="px-5 py-3">SS &amp; Kode SK</th>
                                <th class="px-4 py-3">Uraian Sasaran Kinerja (SK)</th>
                                <th class="px-4 py-3">Referensi Program Kerja RKA</th>
                                <th class="px-5 py-3">Ketersediaan {{ $selectedPeriod->year }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($objectives as $obj)
                                @php
                                    $skCode = strtoupper(trim((string) ($obj->sk_code ?: $obj->code)));
                                    $isUsed = isset($usedLookup[$skCode]);
                                    $progs = $obj->programOptions();
                                @endphp
                                <tr class="align-top hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="inline-flex rounded border border-teal-300 bg-teal-50 px-2 py-0.5 font-mono text-[11px] font-bold text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200">{{ $obj->ss_code }}</span>
                                        <span class="mt-1 block font-mono text-xs font-bold text-slate-950 dark:text-white">{{ $skCode }}</span>
                                    </td>
                                    <td class="max-w-md px-4 py-3">
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $obj->name }}</p>
                                        @if ($obj->strategy)
                                            <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400"><strong>Strategi:</strong> {{ \Illuminate\Support\Str::limit($obj->strategy, 140) }}</p>
                                        @endif
                                    </td>
                                    <td class="max-w-sm px-4 py-3 text-slate-700 dark:text-slate-300">
                                        {{ $progs !== [] ? \Illuminate\Support\Str::limit($progs[0], 140) : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        @if ($isUsed)
                                            <span class="inline-flex rounded border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200">
                                                Sudah Dipakai
                                            </span>
                                        @else
                                            <span class="inline-flex rounded border border-teal-300 bg-teal-50 px-2.5 py-1 text-[11px] font-bold text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200">
                                                Tersedia
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-600 dark:text-slate-400">
                                        @if ($selectedSs !== '' && $searchQuery === '')
                                            Unit ini tidak memiliki Sasaran Kinerja pada Sasaran Strategis tersebut ({{ $selectedSs }}).
                                        @else
                                            Tidak ada Sasaran Kinerja yang cocok dengan filter pencarian.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endunless
    </div>
</x-app-layout>
