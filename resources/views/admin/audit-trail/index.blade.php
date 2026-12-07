<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Jejak Audit Permanen · Aktivitas Risiko &amp; Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Riwayat Evaluasi &amp; Audit Trail Unit Kerja</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Seluruh riwayat pengajuan risiko, koreksi Validasi Admin, revisi unit, pengelolaan master data (Kategori, Sasaran, Unit, Periode, Pengumuman, Akun), serta Mode Maintenance terekam permanen di sini.</p>
            </div>
            <a href="{{ route('risks.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                Kembali ke Risk Register
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Panel Filter Multi-Dimensi per Unit Kerja, Aktivitas, Tanggal & Kata Kunci --}}
        <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="audit-filter-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="audit-filter-heading" class="text-sm font-bold text-slate-950 dark:text-white">Filter Riwayat per Unit Kerja &amp; Aktivitas</h2>
                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Pilih unit kerja dari dropdown atau klik langsung tombol cepat unit di bawah untuk menyaring riwayat revisi dan aksi admin.</p>
                </div>
                @if ($selectedUnitId || $selectedAction || $dateFrom !== '' || $dateTo !== '' || $searchQuery !== '')
                    <a href="{{ route('admin.audit-trail.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        Reset Semua Filter
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.audit-trail.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="sm:col-span-2">
                    <label for="at_unit" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Unit Kerja</label>
                    <select id="at_unit" name="risk_unit_id" onchange="this.form.submit()" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Semua Unit Kerja &amp; Aksi Sistem ({{ $totalAllLogs }} log)</option>
                        @foreach ($riskUnits as $ru)
                            @php $uCount = $unitLogCounts[$ru->id] ?? 0; @endphp
                            <option value="{{ $ru->id }}" @selected((string) $selectedUnitId === (string) $ru->id)>
                                {{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}{{ $uCount > 0 ? ' (' . $uCount . ' log)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="at_action" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Aktivitas</label>
                    <select id="at_action" name="action" onchange="this.form.submit()" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Semua Aktivitas</option>
                        <optgroup label="Siklus Risiko Unit">
                            <option value="submitted" @selected($selectedAction === 'submitted')>Pengajuan Baru Unit</option>
                            <option value="revised_by_unit" @selected($selectedAction === 'revised_by_unit')>Revisi Dikirim Ulang Unit</option>
                            <option value="evidence_uploaded" @selected($selectedAction === 'evidence_uploaded')>Unggah Dokumen Evidence</option>
                            <option value="monitoring_updated" @selected($selectedAction === 'monitoring_updated')>Pembaruan Monitoring</option>
                            <option value="risk_deleted" @selected($selectedAction === 'risk_deleted')>Entri Risiko Dihapus</option>
                        </optgroup>
                        <optgroup label="Validasi Admin">
                            <option value="approved" @selected($selectedAction === 'approved')>Sudah Sesuai (Validasi Admin)</option>
                            <option value="revision_requested" @selected($selectedAction === 'revision_requested')>Catatan Koreksi (Perlu Revisi)</option>
                            <option value="unlocked" @selected($selectedAction === 'unlocked')>Buka Kunci oleh Admin</option>
                            <option value="rejected" @selected($selectedAction === 'rejected')>Ditolak Admin</option>
                        </optgroup>
                        <optgroup label="Administrasi &amp; Master Data">
                            <option value="category_created" @selected($selectedAction === 'category_created')>Kategori Ditambahkan</option>
                            <option value="category_updated" @selected($selectedAction === 'category_updated')>Kategori Diperbarui</option>
                            <option value="category_deleted" @selected($selectedAction === 'category_deleted')>Kategori Dihapus</option>
                            <option value="objective_created" @selected($selectedAction === 'objective_created')>Sasaran Ditambahkan</option>
                            <option value="objective_updated" @selected($selectedAction === 'objective_updated')>Sasaran Diperbarui</option>
                            <option value="objective_deleted" @selected($selectedAction === 'objective_deleted')>Sasaran Dihapus</option>
                            <option value="unit_created" @selected($selectedAction === 'unit_created')>Unit Kerja Ditambahkan</option>
                            <option value="unit_updated" @selected($selectedAction === 'unit_updated')>Unit Kerja Diperbarui</option>
                            <option value="unit_deleted" @selected($selectedAction === 'unit_deleted')>Unit Kerja Dihapus</option>
                            <option value="period_created" @selected($selectedAction === 'period_created')>Periode Dibuka</option>
                            <option value="period_updated" @selected($selectedAction === 'period_updated')>Periode Diperbarui</option>
                            <option value="period_toggled" @selected($selectedAction === 'period_toggled')>Status Periode Diubah</option>
                            <option value="announcement_created" @selected($selectedAction === 'announcement_created')>Pengumuman Diterbitkan</option>
                            <option value="announcement_deleted" @selected($selectedAction === 'announcement_deleted')>Pengumuman Dihapus</option>
                            <option value="account_created" @selected($selectedAction === 'account_created')>Akun Unit Dibuat</option>
                            <option value="password_reset" @selected($selectedAction === 'password_reset')>Reset Kata Sandi Unit</option>
                            <option value="notification_sent" @selected($selectedAction === 'notification_sent')>Notifikasi Admin Dikirim</option>
                            <option value="notification_deleted" @selected($selectedAction === 'notification_deleted')>Notifikasi Admin Dihapus</option>
                            <option value="maintenance_updated" @selected($selectedAction === 'maintenance_updated')>Mode Maintenance Diubah</option>
                        </optgroup>
                    </select>
                </div>

                <div>
                    <label for="at_date_from" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Dari Tanggal</label>
                    <input id="at_date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>

                <div>
                    <label for="at_date_to" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Sampai Tanggal</label>
                    <input id="at_date_to" type="date" name="date_to" value="{{ $dateTo }}" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                        Terapkan Filter
                    </button>
                </div>

                <div class="sm:col-span-2 lg:col-span-6">
                    <label for="at_q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Cari Kode, Nama Unit, atau Isi Catatan</label>
                    <input id="at_q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari kode risiko, kode master data, nama unit, atau isi catatan..." class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>
            </form>

            {{-- Filter Cepat Unit Kerja yang Memiliki Aktivitas Riwayat --}}
            @if ($unitsWithLogs->isNotEmpty())
                <div class="mt-4 border-t border-slate-200 pt-3.5 dark:border-slate-800">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Filter Cepat Unit Memiliki Riwayat</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ route('admin.audit-trail.index', array_filter(['action' => $selectedAction, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'q' => $searchQuery])) }}"
                           class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-semibold transition-colors {{ ! $selectedUnitId ? 'border-[#0B2D48] bg-[#0B2D48] text-white dark:border-teal-600 dark:bg-teal-700' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}">
                            <span>Semua</span>
                            <span class="font-mono text-[11px] opacity-90">({{ $totalAllLogs }})</span>
                        </a>
                        @foreach ($unitsWithLogs as $uLog)
                            @php $isCurrent = (string) $selectedUnitId === (string) $uLog->id; @endphp
                            <a href="{{ route('admin.audit-trail.index', array_filter(['risk_unit_id' => $uLog->id, 'action' => $selectedAction, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'q' => $searchQuery])) }}"
                               class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-semibold transition-colors {{ $isCurrent ? 'border-[#0B2D48] bg-[#0B2D48] text-white dark:border-teal-600 dark:bg-teal-700' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}">
                                <span class="font-mono">{{ $uLog->code ?: $uLog->name }}</span>
                                <span class="font-mono text-[11px] opacity-90">({{ $unitLogCounts[$uLog->id] ?? 0 }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="audit-log-heading">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="audit-log-heading" class="text-base font-bold text-slate-950 dark:text-white">
                        Catatan Riwayat Evaluasi &amp; Aktivitas Sistem ({{ $histories->total() }} Log)
                    </h2>
                    @if ($selectedUnitModel)
                        <p class="mt-0.5 text-xs font-semibold text-[#0F766E] dark:text-teal-300">
                            Sedang memfilter khusus unit: {{ $selectedUnitModel->code ? $selectedUnitModel->code . ' - ' : '' }}{{ $selectedUnitModel->name }}
                        </p>
                    @endif
                </div>

                <form method="GET" action="{{ route('admin.audit-trail.index') }}" class="flex items-center gap-2">
                    @if ($selectedAction)
                        <input type="hidden" name="action" value="{{ $selectedAction }}">
                    @endif
                    @if ($dateFrom !== '')
                        <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                    @endif
                    @if ($dateTo !== '')
                        <input type="hidden" name="date_to" value="{{ $dateTo }}">
                    @endif
                    @if ($searchQuery !== '')
                        <input type="hidden" name="q" value="{{ $searchQuery }}">
                    @endif
                    <label for="at_quick_unit" class="sr-only">Filter cepat unit kerja pada log</label>
                    <select id="at_quick_unit" name="risk_unit_id" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-slate-50 pr-8 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">Tampilkan Semua Unit &amp; Sistem</option>
                        @foreach ($riskUnits as $ru)
                            <option value="{{ $ru->id }}" @selected((string) $selectedUnitId === (string) $ru->id)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($histories as $log)
                    <article class="space-y-2.5 px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded bg-[#0B2D48] px-2 py-0.5 font-mono font-bold text-white dark:bg-teal-700">{{ $log->code }}</span>
                                <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $log->action_label }}</span>
                                @if ($log->riskUnit)
                                    <a href="{{ route('admin.audit-trail.index', array_filter(['risk_unit_id' => $log->riskUnit->id, 'action' => $selectedAction])) }}"
                                       title="Klik untuk memfilter riwayat unit ini saja"
                                       class="font-semibold text-[#0F766E] underline decoration-dotted underline-offset-4 hover:text-teal-800 dark:text-teal-300">
                                        {{ $log->riskUnit->name }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-600 dark:text-slate-400">Sistem / Master Data</span>
                                @endif
                                @if ($log->status_label)
                                    <span class="rounded border border-slate-300 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-300">Status: {{ $log->status_label }}</span>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-slate-600 dark:text-slate-400">
                                {{ $log->created_at?->format('d/m/Y H:i') }} WIB · {{ $log->actor_name }}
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
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Setiap pengajuan risiko, validasi Admin, pengelolaan master data, perubahan periode, pengumuman, dan Mode Maintenance akan tercatat otomatis di sini.</p>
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
