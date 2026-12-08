@php
    use App\Models\RiskUnit;
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Bagan Struktur Organisasi ITPLN Tahun 2026</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Direktori Unit Kerja &amp; Jabatan Pemilik Risiko 2026</h1>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Akun unit kerja mencakup Kepala Bagian / Pimpinan Unit berlabel Biru (Rektorat &amp; Pusat/Lembaga), Hijau (Fakultas, Vokasi &amp; Pascasarjana), dan Cokelat Muda (Sub-Bagian Warek I s/d IV &amp; BPSR/BPK/BPI).</p>
            </div>
            <p class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">
                {{ $units->where('is_active', true)->count() }} aktif dari {{ $units->count() }} unit
            </p>
        </div>
    </x-slot>

    <div x-data="{ deleteModal: { open: false, label: '', url: '' } }"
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

        <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-6" aria-labelledby="tambah-unit-heading">
            <h2 id="tambah-unit-heading" class="text-base font-bold text-slate-950 dark:text-white">Tambah Unit Kerja Baru</h2>

            <form method="POST" action="{{ route('admin.risk-units.store') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                <div>
                    <x-input-label for="unit_code" value="Kode Singkatan Unit" />
                    <x-text-input id="unit_code" name="code" :value="old('code')" maxlength="24" placeholder="Contoh: BPSR" class="mt-1 block w-full font-mono" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="unit_name" value="Nama Resmi Unit Kerja (Struktur 2026)" />
                    <x-text-input id="unit_name" name="name" :value="old('name')" required maxlength="255" placeholder="Contoh: Bagian Perencanaan Strategis & Risiko (BPSR)" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="unit_tier" value="Kelompok Warna Bagan 2026" />
                    <select id="unit_tier" name="org_tier_color" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        <option value="{{ RiskUnit::TIER_BIRU }}">Biru (Rektorat / Pusat / Lembaga)</option>
                        <option value="{{ RiskUnit::TIER_HIJAU }}">Hijau (Fakultas / Vokasi / Pascasarjana)</option>
                        <option value="{{ RiskUnit::TIER_COKELAT_MUDA }}" selected>Cokelat Muda (Sub-Kepala Bagian)</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="unit_group" value="Induk Koordinasi / Bidang" />
                    <x-text-input id="unit_group" name="parent_group" :value="old('parent_group')" maxlength="120" placeholder="Contoh: Warek I / PRP" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="unit_head" value="Nomenklatur Jabatan Pimpinan 2026" />
                    <x-text-input id="unit_head" name="head_title" :value="old('head_title')" maxlength="180" placeholder="Contoh: Kepala Bagian BPSR" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-3">
                    <x-input-label for="unit_positions" value="Daftar Jabatan Pemilik / PIC di Bawah Unit (Pisahkan dengan koma atau baris baru)" />
                    <textarea id="unit_positions" name="positions_text" rows="2" placeholder="Kepala Bagian, Kepala Subbagian, Koordinator Layanan, PIC Risiko" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ old('positions_text') }}</textarea>
                </div>
                <div class="sm:col-span-3">
                    <x-primary-button>Tambah Unit Kerja</x-primary-button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27]" aria-labelledby="daftar-unit">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <h2 id="daftar-unit" class="text-base font-bold text-slate-950 dark:text-white">Daftar Unit Kerja Struktur Organisasi 2026 &amp; Jabatan PIC</h2>
            </div>
            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($units as $idx => $unit)
                    @php
                        $tierBadge = match ($unit->org_tier_color) {
                            RiskUnit::TIER_BIRU => ['Biru (Rektorat/Pusat)', 'border-sky-300 bg-sky-50 text-sky-950 dark:border-sky-700 dark:bg-sky-950/60 dark:text-sky-200'],
                            RiskUnit::TIER_HIJAU => ['Hijau (Fakultas/Sekolah)', 'border-emerald-300 bg-emerald-50 text-emerald-950 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-200'],
                            default => ['Cokelat Muda (Sub-Bagian)', 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200'],
                        };
                    @endphp
                    <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-start lg:justify-between sm:px-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-slate-500">{{ $idx + 1 }}.</span>
                                @if ($unit->code)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-900 dark:bg-slate-800 dark:text-slate-200">{{ $unit->code }}</span>
                                @endif
                                <span class="text-sm font-bold text-slate-950 dark:text-white">{{ $unit->name }}</span>
                                <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $tierBadge[1] }}">{{ $tierBadge[0] }}</span>
                                @if ($unit->parent_group)
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Induk: {{ $unit->parent_group }}</span>
                                @endif
                                <span class="font-mono text-xs text-slate-600 dark:text-slate-400">({{ $unit->risks_count }} risiko · {{ $unit->users_count }} akun)</span>
                                <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $unit->is_active ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' : 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                <strong>Pimpinan (8A):</strong> {{ $unit->head_title ?: '-' }} · <strong>Jabatan PIC:</strong> {{ implode(' · ', $unit->availablePositions()) }}
                            </p>
                            <details class="mt-2">
                                <summary class="inline-flex min-h-[2rem] items-center text-xs font-semibold text-[#0F766E] underline underline-offset-4 dark:text-teal-300">
                                    Ubah struktur 2026 / daftar jabatan PIC
                                </summary>
                                <form method="POST" action="{{ route('admin.risk-units.update', $unit) }}" class="mt-2 grid gap-2 rounded-md border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900 sm:grid-cols-3">
                                    @csrf
                                    @method('PATCH')
                                    <input name="code" value="{{ $unit->code }}" placeholder="Kode" class="min-h-[2.5rem] rounded border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    <input name="name" value="{{ $unit->name }}" required class="min-h-[2.5rem] rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 sm:col-span-2">
                                    <select name="org_tier_color" class="min-h-[2.5rem] rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        <option value="{{ RiskUnit::TIER_BIRU }}" @selected($unit->org_tier_color === RiskUnit::TIER_BIRU)>Biru (Rektorat/Pusat)</option>
                                        <option value="{{ RiskUnit::TIER_HIJAU }}" @selected($unit->org_tier_color === RiskUnit::TIER_HIJAU)>Hijau (Fakultas/Sekolah)</option>
                                        <option value="{{ RiskUnit::TIER_COKELAT_MUDA }}" @selected($unit->org_tier_color === RiskUnit::TIER_COKELAT_MUDA)>Cokelat Muda (Sub-Bagian)</option>
                                    </select>
                                    <input name="parent_group" value="{{ $unit->parent_group }}" placeholder="Induk (misal Warek I)" class="min-h-[2.5rem] rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    <input name="head_title" value="{{ $unit->head_title }}" placeholder="Jabatan Pimpinan 2026" class="min-h-[2.5rem] rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    <textarea name="positions_text" rows="2" class="rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 sm:col-span-3">{{ implode("\n", $unit->availablePositions()) }}</textarea>
                                    <div>
                                        <button type="submit" class="inline-flex min-h-[2.5rem] items-center rounded-md bg-[#0B2D48] px-3 py-1.5 text-xs font-semibold text-white dark:bg-teal-700">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </details>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.risk-units.update', $unit) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $unit->is_active ? 0 : 1 }}">
                                <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    {{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            @if ($unit->risks_count === 0 && $unit->users_count === 0)
                                <button type="button"
                                        @click="deleteModal = { open: true, label: @js(($unit->code ? $unit->code . ' - ' : '') . $unit->name), url: @js(route('admin.risk-units.destroy', $unit)) }"
                                        class="inline-flex min-h-[2.75rem] items-center rounded-md border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                    Hapus
                                </button>
                            @else
                                <span class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400"
                                      title="Unit yang memiliki akun atau entri risiko tidak dapat dihapus permanen demi keutuhan data; gunakan Nonaktifkan.">
                                    Tertaut akun/risiko
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-600 dark:text-slate-300">Belum ada unit kerja terdaftar.</p>
                @endforelse
            </div>
        </section>

        {{-- Modal Konfirmasi Hapus Permanen Unit Kerja --}}
        <template x-if="deleteModal.open">
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-unit-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]"
                 @click.self="deleteModal.open = false">
                <div class="w-full max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <h2 id="delete-unit-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                        Konfirmasi Hapus Permanen Unit Kerja
                    </h2>
                    <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                        Unit kerja berikut belum memiliki entri risiko maupun akun tertaut. Anda yakin ingin menghapusnya secara permanen?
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
