<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Kontrol Operasional Administrator</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Mode Maintenance Sistem</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Aktifkan mode pemeliharaan untuk membatasi sementara akses akun Unit Kerja saat sinkronisasi data atau pembaruan jadwal. Akun Administrator tetap dapat mengakses seluruh menu.</p>
            </div>
            <span class="inline-flex min-h-[2.25rem] items-center rounded-md border px-3 py-1 font-mono text-xs font-bold {{ $meta['enabled'] ? 'border-amber-400 bg-amber-50 text-amber-950 dark:border-amber-600 dark:bg-amber-950/60 dark:text-amber-200' : 'border-teal-400 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' }}">
                {{ $meta['enabled'] ? 'STATUS: MAINTENANCE AKTIF (503)' : 'STATUS: SISTEM NORMAL (ONLINE)' }}
            </span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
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

        <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="maintenance-form-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4 dark:border-slate-800">
                <div>
                    <h2 id="maintenance-form-heading" class="text-base font-bold text-slate-950 dark:text-white">Pengaturan Status &amp; Pesan Pemeliharaan</h2>
                    @if ($meta['updated_at'])
                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                            Terakhir diubah pada <span class="font-mono">{{ $meta['updated_at']->format('d/m/Y H:i') }} WIB</span>
                            @if ($meta['updated_by_name'])
                                oleh <strong>{{ $meta['updated_by_name'] }}</strong>
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('admin.maintenance.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="mnt_enabled" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Status Operasional Aplikasi <span class="text-rose-700 dark:text-rose-400">*</span></label>
                    <select id="mnt_enabled" name="enabled" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        <option value="0" @selected(! $meta['enabled'])>Nonaktif (Sistem Normal - Seluruh 34 Unit Kerja Dapat Mengakses)</option>
                        <option value="1" @selected($meta['enabled'])>Aktif (Mode Maintenance - Unit Kerja Melihat Halaman 503, Hanya Admin yang Masuk)</option>
                    </select>
                </div>

                <div>
                    <label for="mnt_message" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Pesan Pemberitahuan di Halaman Maintenance <span class="text-rose-700 dark:text-rose-400">*</span></label>
                    <textarea id="mnt_message" name="message" rows="3" required maxlength="1000" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ old('message', $meta['message']) }}</textarea>
                </div>

                <div>
                    <label for="mnt_until" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Perkiraan Waktu Selesai (Opsional)</label>
                    <input id="mnt_until" type="text" name="until" maxlength="100" value="{{ old('until', $meta['until']) }}" placeholder="Contoh: Senin, 08/12/2026 pukul 14:00 WIB" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-primary-button>Simpan Pengaturan Maintenance</x-primary-button>
                </div>
            </form>
        </section>

        <section class="rounded-lg border border-slate-300 bg-white p-5 text-xs text-slate-700 dark:border-slate-800 dark:bg-[#0F1824] dark:text-slate-300 sm:p-6">
            <h2 class="text-sm font-bold text-slate-950 dark:text-white">Perilaku Mode Maintenance</h2>
            <ul class="mt-2 list-inside list-disc space-y-1.5 leading-5">
                <li>Saat aktif, seluruh akun Unit Kerja dan pengunjung umum akan menerima halaman resmi HTTP 503 berisi pesan di atas.</li>
                <li>Halaman <code>/login</code> tetap dibuka sehingga Administrator selalu dapat masuk kembali untuk mematikan Mode Maintenance.</li>
                <li>Setiap pengaktifan atau penonaktifan otomatis tercatat permanen pada halaman Audit Trail Unit.</li>
            </ul>
        </section>
    </div>
</x-app-layout>
