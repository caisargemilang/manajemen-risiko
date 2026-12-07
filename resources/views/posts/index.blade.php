<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Informasi Resmi Manajemen Risiko ITPLN</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Posts &amp; Pengumuman Resmi</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Seluruh surat edaran, jadwal pengisian siklus tahunan, dan panduan resmi yang ditujukan bagi unit kerja Anda.</p>
            </div>
            @if ($isAdmin)
                <a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                    Kelola Pengumuman (Admin)
                </a>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        @forelse ($announcements as $ann)
            <article class="rounded-lg border border-slate-300 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-[#0F1824] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-[#0B2D48] px-2.5 py-0.5 text-[11px] font-bold text-white dark:bg-teal-700">{{ $ann->label }}</span>
                        <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            {{ $ann->scope === 'global' ? 'Siaran Global Seluruh Unit' : 'Khusus Unit Kerja Terpilih' }}
                        </span>
                    </div>
                    <span class="font-mono text-xs text-slate-600 dark:text-slate-400">{{ $ann->created_at?->format('d/m/Y H:i') }} WIB</span>
                </div>
                <h2 class="mt-3 text-base font-bold text-slate-950 dark:text-white">{{ $ann->title }}</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-300">{{ $ann->body }}</p>
                @if ($ann->expires_at)
                    <p class="mt-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">Berlaku hingga: {{ $ann->expires_at->format('d/m/Y H:i') }} WIB</p>
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-800 dark:bg-[#0F1824]">
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Belum ada pengumuman aktif saat ini</p>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Informasi kebijakan dan tenggat waktu dari Admin akan tampil otomatis pada halaman ini.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
