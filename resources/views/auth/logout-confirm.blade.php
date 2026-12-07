<x-guest-layout
    card-title="Konfirmasi Keluar Sistem"
    card-subtitle="Anda mengakses alamat keluar secara langsung. Klik tombol di bawah untuk mengakhiri sesi akun secara aman.">
    <div class="space-y-4">
        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
            <p class="font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
            <p class="mt-0.5 font-mono">{{ auth()->user()->email }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="space-y-3">
            @csrf
            <button type="submit" class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-rose-800">
                Ya, Keluar dari Sistem
            </button>
        </form>

        <a href="{{ route('dashboard') }}" class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
            Kembali ke Dashboard
        </a>
    </div>
</x-guest-layout>
