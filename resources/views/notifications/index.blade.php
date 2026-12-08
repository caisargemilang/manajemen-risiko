<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Komunikasi Dua Arah · Notifikasi Terkendali</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Pusat Notifikasi &amp; Komunikasi Unit Kerja</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                    {{ $isAdmin ? 'Notifikasi pengajuan unit otomatis hilang dari lonceng setelah Validasi Admin dieksekusi. Kirim peringatan privat ke unit tertentu atau broadcast global ke seluruh unit kerja.' : 'Notifikasi berlabel Perlu Aksi hilang otomatis setelah tindak lanjut dikirim; notifikasi Informasi hilang langsung begitu diklik atau dibaca.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('notifications.index', ['filter' => $filter === 'all' ? 'active' : 'all']) }}"
                   class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    {{ $filter === 'all' ? 'Tampilkan Aktif Lonceng (' . $unreadCount . ')' : 'Tampilkan Seluruh Riwayat' }}
                </a>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                            Bersihkan Notifikasi Informasi
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div x-data="{ deleteNotifModal: { open: false, title: '', url: '' } }"
         @pageshow.window="deleteNotifModal.open = false"
         @pagehide.window="deleteNotifModal.open = false"
         @keydown.escape.window="if (deleteNotifModal.open) deleteNotifModal.open = false"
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

        @if ($isAdmin)
            <section x-data="{ noticeScope: @js(old('notice_scope', 'targeted')) }" class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#0F1824] sm:p-6" aria-labelledby="direct-notice-heading">
                <h2 id="direct-notice-heading" class="text-base font-bold text-slate-950 dark:text-white">Kirim Notifikasi Privat Unit atau Broadcast Global</h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Pemberitahuan privat hanya tampil pada akun unit kerja tujuan dan tidak terlihat oleh unit lain. Gunakan opsi Global Broadcast untuk mengirim ke seluruh unit kerja aktif sekaligus.</p>

                <form method="POST" action="{{ route('notifications.direct-notice') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="dn_scope" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Cakupan Pengiriman Notifikasi <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <select id="dn_scope" name="notice_scope" x-model="noticeScope" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="targeted">Pemberitahuan Privat (Khusus Unit Kerja Terpilih)</option>
                            <option value="global">Broadcast Global (Seluruh Unit Kerja Aktif)</option>
                        </select>
                    </div>

                    <div>
                        <label for="dn_title" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Judul Pemberitahuan / Instruksi Admin <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <input id="dn_title" name="title" value="{{ old('title') }}" required maxlength="200" placeholder="Contoh: Pengingat Kelengkapan Bukti Dokumen Monitoring Triwulan I" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="dn_message" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Isi Pesan / Arahan Admin <span class="text-rose-700 dark:text-rose-400">*</span></label>
                        <textarea id="dn_message" name="message" rows="2" required maxlength="2000" placeholder="Tuliskan catatan koreksi, pengingat tenggat waktu, atau arahan resmi bagi unit kerja penerima" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ old('message') }}</textarea>
                    </div>

                    <fieldset x-show="noticeScope === 'targeted'">
                        <legend class="text-sm font-semibold text-slate-800 dark:text-slate-200">Pilih Unit Kerja Tujuan Privat <span class="text-rose-700 dark:text-rose-400">*</span></legend>
                        <div class="mt-2 grid max-h-52 grid-cols-1 gap-2 overflow-y-auto rounded-md border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($riskUnits as $ru)
                                <label class="inline-flex min-h-[2.25rem] items-center gap-2 rounded px-2 py-1 text-xs font-medium text-slate-800 hover:bg-white dark:text-slate-200 dark:hover:bg-slate-800">
                                    <input type="checkbox" name="risk_unit_ids[]" value="{{ $ru->id }}" class="h-4 w-4 rounded border-slate-300 text-[#0F766E] focus:ring-[#0F766E]">
                                    <span>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div x-show="noticeScope === 'global'" x-cloak class="rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        Notifikasi ini akan disiarkan secara menyeluruh ke semua <strong>{{ $riskUnits->count() }} unit kerja aktif</strong> dalam Struktur Organisasi ITPLN 2026.
                    </div>

                    <div>
                        <x-primary-button>
                            <span x-text="noticeScope === 'global' ? 'Kirim Broadcast Global ke Seluruh Unit' : 'Kirim Pemberitahuan Privat ke Unit Terpilih'">Kirim Pemberitahuan</span>
                        </x-primary-button>
                    </div>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0F1824]" aria-labelledby="inbox-heading">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <h2 id="inbox-heading" class="text-base font-bold text-slate-950 dark:text-white">
                    {{ $filter === 'all' ? 'Seluruh Riwayat Notifikasi' : 'Notifikasi Aktif pada Lonceng' }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                    Notifikasi ditampilkan secara netral tanpa pembedaan warna dan berfokus pada status penyelesaian aksi atau status baca.
                </p>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($notifications as $notif)
                    @php
                        $typeLabel = match ($notif->type) {
                            'submission' => 'Pengajuan Unit',
                            'approved' => 'Sudah Sesuai (Validasi Admin)',
                            'revision' => 'Perlu Revisi',
                            'rejected' => 'Ditolak Admin',
                            'unlocked' => 'Kunci Formulir Dibuka',
                            'unlock_request' => 'Permohonan Unlock',
                            'broadcast' => 'Broadcast Global Admin',
                            'direct_notice' => 'Instruksi Privat Admin',
                            default => 'Sistem',
                        };
                        $isPendingAction = $notif->requires_action && $notif->resolved_at === null;
                        $isUnreadInfo = ! $notif->requires_action && $notif->read_at === null;
                    @endphp
                    <article class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $typeLabel }}</span>
                                <span class="inline-flex rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    {{ $notif->requires_action ? ($notif->resolved_at ? 'Aksi Selesai' : 'Perlu Aksi') : ($notif->read_at ? 'Sudah Dibaca' : 'Informasi') }}
                                </span>
                                <span class="font-mono text-xs text-slate-600 dark:text-slate-400">{{ $notif->created_at?->format('d/m/Y H:i') }} WIB</span>
                            </div>
                            <h3 class="mt-1.5 text-sm font-bold text-slate-950 dark:text-white">{{ $notif->title }}</h3>
                            <p class="mt-1 text-xs leading-5 text-slate-700 dark:text-slate-300">{{ $notif->message }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if ($notif->action_url)
                                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                    @csrf
                                    <input type="hidden" name="follow" value="1">
                                    <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                                        {{ $isPendingAction ? 'Tindak Lanjuti' : 'Buka Tautan' }}
                                    </button>
                                </form>
                            @endif
                            @if ($isUnreadInfo)
                                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        Tandai telah dibaca
                                    </button>
                                </form>
                            @endif
                            @if ($isAdmin)
                                <button type="button"
                                        @click="deleteNotifModal = { open: true, title: @js($notif->title), url: @js(route('notifications.destroy', $notif)) }"
                                        class="inline-flex min-h-[2.75rem] items-center rounded-md border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Tidak ada notifikasi pada daftar ini</p>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Notifikasi pengajuan, catatan koreksi Validasi Admin, dan siaran resmi akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="border-t border-slate-200 px-5 py-3 dark:border-slate-800">
                    {{ $notifications->links() }}
                </div>
            @endif
        </section>

        {{-- Modal Konfirmasi Hapus Notifikasi (Admin) --}}
        <template x-if="deleteNotifModal.open">
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-notif-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]"
                 @click.self="deleteNotifModal.open = false">
                <div class="w-full max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <h2 id="delete-notif-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                        Konfirmasi Hapus Notifikasi
                    </h2>
                    <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                        Anda yakin ingin menghapus notifikasi ini secara permanen dari kotak masuk penerima?
                    </p>
                    <p class="mt-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" x-text="deleteNotifModal.title"></p>
                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <button type="button" @click="deleteNotifModal.open = false" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            Batalkan
                        </button>
                        <form method="POST" :action="deleteNotifModal.url">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                Ya, Hapus Notifikasi
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
