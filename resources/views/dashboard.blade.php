@php
    use App\Models\Risk;

    $levelColors = [
        'Sangat rendah' => '#7cc24a',
        'Rendah' => '#b6dd62',
        'Moderat' => '#ffe933',
        'Tinggi' => '#ffb81c',
        'Ekstrem' => '#ee3b2f',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-sky-700">RISK MANAGEMENT</p>
                <h2 class="text-xl font-bold leading-tight text-gray-900">Dashboard Risiko</h2>
            </div>
            <p class="text-sm text-gray-500">{{ auth()->user()->name }}</p>
        </div>
    </x-slot>

    <main class="min-h-screen bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-950 via-sky-950 to-sky-800 px-6 py-8 text-white shadow-lg sm:px-9 sm:py-10">
                <div class="pointer-events-none absolute -right-12 -top-24 h-72 w-72 rounded-full border-[40px] border-white/5"></div>
                <div class="pointer-events-none absolute right-28 top-16 h-40 w-40 rounded-full bg-cyan-400/10 blur-2xl"></div>
                <div class="relative max-w-2xl">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-cyan-200">Risk Register ITPLN</p>
                    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Kelola risiko dengan lebih terarah.</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-sky-100 sm:text-base">
                        Pantau tingkat risiko residual, prioritaskan tindakan, dan jaga sasaran unit kerja tetap terkendali.
                    </p>
                    <a href="{{ route('risks.index') }}" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-sky-950 shadow transition hover:bg-cyan-50">
                        Buka Risk Register
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" /></svg>
                    </a>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan risiko">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Total risiko</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $totalRisks }}</p>
                        </div>
                        <span class="rounded-lg bg-sky-50 p-2.5 text-sky-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6v5.5c0 4.4 3.2 7.8 7.5 9.5 4.3-1.7 7.5-5.1 7.5-9.5V6L12 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 3h.01" /></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Terdaftar dari seluruh unit kerja</p>
                </article>
                <article class="rounded-xl border border-rose-100 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Perlu perhatian</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-rose-700">{{ $highRisks }}</p>
                        </div>
                        <span class="rounded-lg bg-rose-50 p-2.5 text-rose-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2.8 19h18.4L12 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 3h.01" /></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Skor residual tinggi atau ekstrem</p>
                </article>
                <article class="rounded-xl border border-amber-100 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Lewat target waktu</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-amber-700">{{ $overdueRisks }}</p>
                        </div>
                        <span class="rounded-lg bg-amber-50 p-2.5 text-amber-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" /></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Tanggal target sudah terlewati</p>
                </article>
                <article class="rounded-xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Risiko terkendali</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-700">{{ $totalRisks - $highRisks }}</p>
                        </div>
                        <span class="rounded-lg bg-emerald-50 p-2.5 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /><circle cx="12" cy="12" r="9" /></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Residual moderat atau lebih rendah</p>
                </article>
            </section>

            <section class="grid gap-6 lg:grid-cols-5">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">Profil risiko residual</h3>
                            <p class="mt-1 text-sm text-slate-500">Sebaran berdasarkan tingkat risiko</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $totalRisks }} total</span>
                    </div>
                    <div class="mt-6 space-y-4">
                        @foreach ($levels as $level => $count)
                            @php $percentage = $totalRisks > 0 ? round(($count / $totalRisks) * 100) : 0; @endphp
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2 font-medium text-slate-700">
                                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $levelColors[$level] }}"></span>
                                        {{ $level }}
                                    </span>
                                    <span class="text-slate-500">{{ $count }} <span class="text-xs">({{ $percentage }}%)</span></span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full transition-all" style="width: {{ $percentage }}%; background-color: {{ $levelColors[$level] }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($totalRisks === 0)
                        <p class="mt-5 rounded-lg bg-sky-50 p-3 text-sm text-sky-800">Tambahkan risiko untuk melihat profil dan prioritas risiko unit Anda.</p>
                    @endif
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3 sm:p-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">Prioritas tindak lanjut</h3>
                            <p class="mt-1 text-sm text-slate-500">Risiko residual tinggi dan ekstrem yang perlu ditinjau</p>
                        </div>
                        <a href="{{ route('risks.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Lihat register <span aria-hidden="true">&rarr;</span></a>
                    </div>
                    <div class="mt-5 space-y-3">
                        @forelse ($attentionRisks as $risk)
                            @php [$level, $color] = Risk::level($risk->residual_score); @endphp
                            <div class="flex items-start gap-3 rounded-lg border border-slate-100 p-3 sm:items-center">
                                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-slate-900 sm:mt-0" style="background-color: {{ $color }}">{{ $risk->residual_score }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $risk->code }} <span class="font-normal text-slate-500">· {{ $level }}</span></p>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $risk->event }}</p>
                                </div>
                                @if ($risk->due)
                                    <span class="hidden whitespace-nowrap text-xs text-slate-500 sm:block">Target {{ $risk->due->format('d M Y') }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-slate-200 px-4 py-8 text-center">
                                <p class="font-medium text-slate-700">Belum ada risiko berprioritas tinggi</p>
                                <p class="mt-1 text-sm text-slate-500">Risiko tinggi atau ekstrem akan tampil di bagian ini.</p>
                            </div>
                        @endforelse
                    </div>
                </article>
            </section>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-semibold text-slate-900">Risiko terbaru</h3>
                        <p class="mt-1 text-sm text-slate-500">Pembaruan terakhir pada risk register Anda</p>
                    </div>
                    <a href="{{ route('risks.index') }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Buka register</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold sm:px-6">Kode</th>
                                <th class="px-5 py-3 font-semibold">Unit kerja</th>
                                <th class="px-5 py-3 font-semibold">Peristiwa risiko</th>
                                <th class="px-5 py-3 font-semibold">Kategori</th>
                                <th class="px-5 py-3 font-semibold">Residual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentRisks as $risk)
                                @php [$level, $color] = Risk::level($risk->residual_score); @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 font-semibold text-slate-800 sm:px-6">{{ $risk->code }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $risk->user->name }}</td>
                                    <td class="max-w-md px-5 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($risk->event, 90) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ Risk::CATEGORIES[$risk->category][0] }}</td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold text-slate-800" style="background-color: {{ $color }}">{{ $risk->residual_score }} · {{ $level }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center sm:px-6">
                                        <p class="font-medium text-slate-700">Register risiko masih kosong</p>
                                        <a href="{{ route('risks.index') }}#form-risiko" class="mt-2 inline-block text-sm font-semibold text-sky-700 hover:text-sky-900">Catat risiko pertama Anda &rarr;</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</x-app-layout>
