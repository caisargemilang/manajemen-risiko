<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Modul Siaran Kebijakan Admin</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Posts &amp; Pengumuman (Global dan Tertarget)</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Siarkan kebijakan manajemen risiko ke seluruh unit kerja atau khusus ke unit kerja terpilih.</p>
            </div>
            <p class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $announcements->where('is_active', true)->count() }} pengumuman aktif</p>
        </div>
    </x-slot>

    <div x-data="{ deleteModal: { open: false, title: '', url: '' } }"
         @pageshow.window="deleteModal.open = false"
         @pagehide.window="deleteModal.open = false"
         @keydown.escape.window="if (deleteModal.open) deleteModal.open = false"
         class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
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

        <section x-data="{ scope: @js(old('scope', 'global')) }" class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="form-broadcast-heading">
            <h2 id="form-broadcast-heading" class="text-base font-bold text-slate-950 dark:text-white">Buat Post / Pengumuman Baru</h2>

            <form method="POST" action="{{ route('admin.announcements.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="bc_title" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Judul Pengumuman <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="bc_title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Pembukaan Siklus Pengisian Risk Register Tahun Anggaran 2026" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="bc_label" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Kategori Informasi <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <select id="bc_label" name="label" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            @foreach (['Siklus Tahunan', 'Surat Edaran Manajemen', 'Pedoman ISO 31000', 'Batas Waktu Monitoring'] as $lbl)
                                <option value="{{ $lbl }}" @selected(old('label') === $lbl)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="bc_body" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Isi Pengumuman / Panduan <span class="text-rose-700 dark:text-rose-400">*</span></label>
                    <textarea id="bc_body" name="body" rows="3" required maxlength="4000" placeholder="Tuliskan informasi kebijakan, jadwal pengisian, atau instruksi khusus untuk penerima" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ old('body') }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bc_scope" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Cakupan Penerima <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <select id="bc_scope" name="scope" x-model="scope" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="global">Pengumuman Global (Broadcast Seluruh Unit Kerja)</option>
                            <option value="targeted">Pengumuman Tertarget (Hanya Unit Kerja Terpilih)</option>
                        </select>
                    </div>
                    <div>
                        <label for="bc_expires" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Berlaku Sampai (Opsional)</label>
                        <input id="bc_expires" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                </div>

                <fieldset x-show="scope === 'targeted'" x-cloak>
                    <legend class="text-sm font-semibold text-slate-800 dark:text-slate-200">Pilih Unit Kerja Target Penerima <span class="text-rose-700 dark:text-rose-400">*</span></legend>
                    <p class="text-xs text-slate-600 dark:text-slate-300">Unit kerja di luar daftar yang dicentang tidak akan melihat pengumuman ini pada dashboard mereka.</p>
                    <div class="mt-2 grid max-h-52 grid-cols-1 gap-2 overflow-y-auto rounded-md border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($riskUnits as $ru)
                            <label class="inline-flex min-h-[2.25rem] items-center gap-2 rounded px-2 py-1 text-xs font-medium text-slate-800 hover:bg-white dark:text-slate-200 dark:hover:bg-slate-800">
                                <input type="checkbox" name="risk_unit_ids[]" value="{{ $ru->id }}" class="h-4 w-4 rounded border-slate-300 text-[#0F766E] focus:ring-[#0F766E]">
                                <span>{{ $ru->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <x-primary-button>Terbitkan Pengumuman</x-primary-button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="list-broadcast-heading">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <h2 id="list-broadcast-heading" class="text-base font-bold text-slate-950 dark:text-white">Daftar Posts / Pengumuman Terbit</h2>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($announcements as $ann)
                    <article class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-[#0B2D48] px-2 py-0.5 text-[11px] font-bold text-white dark:bg-teal-700">{{ $ann->label }}</span>
                                <span class="rounded border px-2 py-0.5 text-[11px] font-bold {{ $ann->scope === 'global' ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/50 dark:text-teal-200' : 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200' }}">
                                    {{ $ann->scope === 'global' ? 'Global (Seluruh Unit)' : 'Tertarget (' . $ann->riskUnits->count() . ' Unit)' }}
                                </span>
                                <span class="text-xs font-semibold {{ $ann->is_active ? 'text-teal-800 dark:text-teal-300' : 'text-slate-500' }}">
                                    {{ $ann->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <h3 class="mt-1.5 text-sm font-bold text-slate-950 dark:text-white">{{ $ann->title }}</h3>
                            <p class="mt-1 text-xs leading-5 text-slate-700 dark:text-slate-300">{{ $ann->body }}</p>
                            @if ($ann->scope === 'targeted' && $ann->riskUnits->isNotEmpty())
                                <p class="mt-1.5 text-[11px] text-slate-600 dark:text-slate-400">
                                    <strong>Target Unit:</strong> {{ $ann->riskUnits->pluck('name')->implode(', ') }}
                                </p>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('admin.announcements.toggle', $ann) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    {{ $ann->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <button type="button"
                                    @click="deleteModal = { open: true, title: @js($ann->title), url: @js(route('admin.announcements.destroy', $ann)) }"
                                    class="inline-flex min-h-[2.75rem] items-center rounded-md border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                Hapus
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-600 dark:text-slate-300">Belum ada pengumuman yang diterbitkan.</p>
                @endforelse
            </div>
        </section>

        {{-- Modal Konfirmasi Hapus Pengumuman --}}
        <template x-if="deleteModal.open">
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-ann-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]"
                 @click.self="deleteModal.open = false">
                <div class="w-full max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <h2 id="delete-ann-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                        Konfirmasi Hapus Pengumuman
                    </h2>
                    <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                        Anda yakin ingin menghapus pengumuman berikut secara permanen?
                    </p>
                    <p class="mt-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" x-text="deleteModal.title"></p>

                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <button type="button"
                                @click="deleteModal.open = false"
                                class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            Batalkan
                        </button>
                        <form method="POST" :action="deleteModal.url">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                Ya, Hapus Pengumuman
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
