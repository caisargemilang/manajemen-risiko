<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Jejak Audit Permanen · Pelacakan Presisi Revisi Unit</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Riwayat Evaluasi &amp; Audit Trail Unit Kerja</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Seluruh catatan koreksi Validasi Admin, pembukaan kunci, dan rincian perubahan elemen (sebelum vs sesudah revisi) terekam permanen dan dapat difilter per unit kerja.</p>
            </div>
            <a href="{{ route('risks.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                Kembali ke Risk Register
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="audit-filter-heading">
            <h2 id="audit-filter-heading" class="text-sm font-bold text-slate-950 dark:text-white">Filter Log Riwayat per Unit Kerja &amp; Aktivitas</h2>

            <form method="GET" action="{{ route('admin.audit-trail.index') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="at_unit" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Unit Kerja</label>
                    <select id="at_unit" name="risk_unit_id" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Semua Unit Kerja</option>
                        @foreach ($riskUnits as $ru)
                            <option value="{{ $ru->id }}" @selected((string) $selectedUnitId === (string) $ru->id)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="at_action" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Aktivitas</label>
                    <select id="at_action" name="action" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Semua Aktivitas</option>
                        <option value="submitted" @selected($selectedAction === 'submitted')>Pengajuan Baru Unit</option>
                        <option value="revised_by_unit" @selected($selectedAction === 'revised_by_unit')>Revisi Dikirim Ulang Unit</option>
                        <option value="evidence_uploaded" @selected($selectedAction === 'evidence_uploaded')>Unggah Dokumen Evidence</option>
                        <option value="monitoring_updated" @selected($selectedAction === 'monitoring_updated')>Pembaruan Monitoring</option>
                        <option value="revision_requested" @selected($selectedAction === 'revision_requested')>Catatan Koreksi Admin (Perlu Revisi)</option>
                        <option value="unlocked" @selected($selectedAction === 'unlocked')>Buka Kunci oleh Admin</option>
                        <option value="approved" @selected($selectedAction === 'approved')>Disetujui Admin</option>
                        <option value="rejected" @selected($selectedAction === 'rejected')>Ditolak Admin</option>
                    </select>
                </div>

                <div>
                    <label for="at_q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Kunci / Kode Risiko</label>
                    <input id="at_q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari kode ITPLN atau isi catatan..." class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex min-h-[2.75rem] flex-1 items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                        Terapkan Filter
                    </button>
                    @if ($selectedUnitId || $selectedAction || $searchQuery !== '')
                        <a href="{{ route('admin.audit-trail.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="audit-log-heading">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <h2 id="audit-log-heading" class="text-base font-bold text-slate-950 dark:text-white">Catatan Riwayat Evaluasi &amp; Perubahan Elemen ({{ $histories->total() }} Log)</h2>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($histories as $log)
                    <article class="space-y-2.5 px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded bg-[#0B2D48] px-2 py-0.5 font-mono font-bold text-white dark:bg-teal-700">{{ $log->risk?->code ?? 'Risiko Terhapus' }}</span>
                                <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $log->actionLabel() }}</span>
                                <span class="font-semibold text-[#0F766E] dark:text-teal-300">{{ $log->riskUnit?->name ?? '-' }}</span>
                                @if ($log->review_status)
                                    <span class="rounded border border-slate-300 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-300">Status: {{ $log->review_status }}</span>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-slate-600 dark:text-slate-400">
                                {{ $log->created_at?->format('d/m/Y H:i') }} WIB · {{ $log->actor?->name ?? ucfirst($log->actor_role) }}
                            </span>
                        </div>

                        @if ($log->note)
                            <p class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <strong>Catatan:</strong> {{ $log->note }}
                            </p>
                        @endif

                        @if (is_array($log->changed_fields) && count($log->changed_fields) > 0)
                            <div class="overflow-x-auto rounded-md border border-slate-200 dark:border-slate-700">
                                <table class="w-full min-w-[36rem] border-collapse text-left text-xs">
                                    <thead class="bg-slate-100 text-[11px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        <tr>
                                            <th class="px-3 py-1.5">Elemen yang Direvisi</th>
                                            <th class="px-3 py-1.5">Nilai Sebelumnya</th>
                                            <th class="px-3 py-1.5">Nilai Baru Setelah Revisi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                        @foreach ($log->changed_fields as $diff)
                                            <tr>
                                                <td class="px-3 py-1.5 font-semibold text-slate-900 dark:text-white">{{ $diff['label'] ?? $diff['field'] }}</td>
                                                <td class="px-3 py-1.5 text-slate-600 dark:text-slate-400">{{ $diff['before'] ?? '-' }}</td>
                                                <td class="px-3 py-1.5 font-semibold text-[#0F766E] dark:text-teal-300">{{ $diff['after'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Belum ada catatan riwayat pada filter ini</p>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Setiap pengajuan, koreksi Admin, pembukaan kunci, dan revisi unit akan tercatat otomatis di sini.</p>
                    </div>
                @endforelse
            </div>

            @if ($histories->hasPages())
                <div class="border-t border-slate-200 px-5 py-3 dark:border-slate-800">
                    {{ $histories->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
