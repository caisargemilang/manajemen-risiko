<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Repositori Bukti Pelaksanaan (Evidence) · Periode {{ $selectedPeriod->year }}</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Document &amp; Bukti Pendukung Mitigasi Risiko</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                    {{ $isAdmin ? 'Seluruh dokumen pendukung (maksimal 2 MB) dan tautan bukti eksternal yang telah dikirimkan oleh unit kerja.' : 'Arsip dokumen evidence dan tautan bukti milik unit kerja Anda sendiri (terisolasi dari unit lain) beserta fasilitas unggah langsung.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('documents.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="doc_period" class="sr-only">Periode Tahun</label>
                    <select id="doc_period" name="period_year" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white pr-8 font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($periods as $p)
                            <option value="{{ $p->year }}" @selected($p->id === $selectedPeriod->id)>Periode {{ $p->year }}</option>
                        @endforeach
                    </select>
                    @if ($isAdmin)
                        <label for="doc_unit" class="sr-only">Filter Unit Kerja</label>
                        <select id="doc_unit" name="owner_unit_id" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white pr-8 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">Semua Unit Kerja</option>
                            @foreach ($riskUnits as $ru)
                                <option value="{{ $ru->id }}" @selected((string) $selectedUnitId === (string) $ru->id)>{{ $ru->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </form>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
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

        @if (! $isAdmin && $risks->isNotEmpty() && $selectedPeriod->isOpen())
            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6"
                     x-data="{
                        selectedId: @js((string) $risks->first()->id),
                        riskMeta: @js($risks->mapWithKeys(fn ($r) => [(string) $r->id => ['url' => route('risks.monitoring.update', $r), 'status' => $r->status ?: \App\Models\Risk::STATUS_NOT_STARTED, 'pct' => (int) ($r->realization_pct ?? 0), 'evidenceUrl' => $r->evidence_url ?? '']])->all())
                     }"
                     aria-labelledby="quick-upload-heading">
                <h2 id="quick-upload-heading" class="text-base font-bold text-slate-950 dark:text-white">Unggah Dokumen Evidence atau Tautkan Link</h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Unggah berkas berformat PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, atau PNG (maksimal 2 MB), atau tempelkan tautan eksternal (misalnya Google Drive).</p>

                <form method="POST"
                      :action="riskMeta[selectedId]?.url || ''"
                      enctype="multipart/form-data"
                      x-data="monitoringForm()"
                      @submit="validateBeforeSubmit($event)"
                      class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="source_page" value="documents">
                    <input type="hidden" name="status" :value="riskMeta[selectedId]?.status || 'Belum Dilaksanakan'">
                    <input type="hidden" name="realization_pct" :value="riskMeta[selectedId]?.pct ?? 0">

                    <template x-if="errorMsg">
                        <div role="alert" class="rounded-md border border-rose-400 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-950 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" x-text="errorMsg"></div>
                    </template>

                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="md:col-span-4">
                            <label for="doc_risk_id" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Pilih Entri Risiko Unit <span class="text-rose-700">*</span></label>
                            <select id="doc_risk_id" x-model="selectedId" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                @foreach ($risks as $r)
                                    <option value="{{ $r->id }}">{{ $r->sk_code ?: $r->code }} - {{ \Illuminate\Support\Str::limit($r->event, 55) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <label for="doc_evidence_file" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Berkas Bukti (Maks. 2 MB)</label>
                            <input id="doc_evidence_file" type="file" name="evidence_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @change="checkFile($event)" class="mt-1 block min-h-[2.75rem] w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Format: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG · Maks. 2 MB.</p>
                        </div>
                        <div class="md:col-span-4">
                            <label for="doc_evidence_url" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Atau Gunakan Link (Google Drive / Repositori)</label>
                            <input id="doc_evidence_url" type="url" name="evidence_url" value="{{ old('evidence_url') }}" maxlength="1000" @blur="checkUrl($event)" placeholder="https://drive.google.com/file/d/..." class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Gunakan URL lengkap http:// atau https:// sebagai pengganti unggah file.</p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-[#0F766E] px-5 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                            Simpan Bukti / Tautan
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="doc-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <div>
                    <h2 id="doc-list-heading" class="text-base font-bold text-slate-950 dark:text-white">Daftar Dokumen &amp; Tautan Evidence ({{ $documents->count() }} Item)</h2>
                    <p class="text-xs text-slate-600 dark:text-slate-400">Berkas unggahan dapat dilihat atau diunduh, sedangkan tautan eksternal dapat langsung dibuka di tab baru.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-100 font-bold uppercase tracking-wider text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3">SS / SK &amp; Kode</th>
                            <th class="px-4 py-3">Unit Kerja</th>
                            <th class="px-4 py-3">Jenis &amp; Berkas / Tautan</th>
                            <th class="px-4 py-3">Peristiwa Risiko</th>
                            <th class="px-4 py-3">Diperbarui</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($documents as $doc)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="block font-mono text-[11px] font-bold text-[#0F766E] dark:text-teal-400">{{ $doc->risk->ss_code ?: 'SS-01' }} / {{ $doc->risk->sk_code ?: $doc->risk->objective_code ?: '-' }}</span>
                                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'q' => $doc->risk->code]) }}" class="font-mono text-[11px] font-semibold text-slate-700 hover:underline dark:text-slate-300">
                                        {{ $doc->risk->code }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-slate-800 dark:text-slate-200">{{ $doc->unit_name }}</td>
                                <td class="max-w-xs px-4 py-3">
                                    <span @class([
                                        'inline-flex rounded border px-1.5 py-0.5 text-[10px] font-bold',
                                        'border-sky-300 bg-sky-50 text-sky-950 dark:border-sky-700 dark:bg-sky-950/60 dark:text-sky-200' => $doc->is_link,
                                        'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' => ! $doc->is_link,
                                    ])>{{ $doc->is_link ? 'Tautan Eksternal' : 'Berkas Unggahan' }}</span>
                                    <p class="mt-1 break-all font-bold text-slate-950 dark:text-white">{{ \Illuminate\Support\Str::limit($doc->name, 75) }}</p>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400">{{ $doc->kind }}</p>
                                </td>
                                <td class="max-w-xs px-4 py-3 text-slate-700 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($doc->risk->event, 85) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600 dark:text-slate-400">{{ $doc->updated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        @if ($doc->is_link)
                                            <a href="{{ $doc->external_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[2.5rem] items-center rounded-md bg-[#0B2D48] px-3 py-1.5 font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                                                Buka Tautan
                                            </a>
                                        @else
                                            <a href="{{ $doc->view_url }}" target="_blank" rel="noopener" class="inline-flex min-h-[2.5rem] items-center rounded-md border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                Lihat
                                            </a>
                                            <a href="{{ $doc->download_url }}" class="inline-flex min-h-[2.5rem] items-center rounded-md bg-[#0B2D48] px-3 py-1.5 font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                                                Unduh
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Belum ada dokumen atau tautan evidence pada periode {{ $selectedPeriod->year }}</p>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Unggah dokumen pendukung (maks. 2 MB) atau tautkan link melalui formulir di atas maupun pada Risk Register.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
