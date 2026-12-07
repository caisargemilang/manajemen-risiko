<x-guest-layout
    card-title="Verifikasi Alamat Email"
    card-subtitle="Periksa kotak masuk email institusi Anda dan buka tautan verifikasi untuk mengaktifkan sesi.">
    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-md border border-emerald-300 bg-emerald-50 p-3 text-sm font-medium text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-200">
            Tautan verifikasi baru telah dikirim ke alamat email terdaftar Anda.
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button>
                Kirim Ulang Email Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md px-2 text-sm font-semibold text-slate-700 underline underline-offset-4 hover:text-slate-950 dark:text-slate-300 dark:hover:text-white">
                Keluar Sesi
            </button>
        </form>
    </div>
</x-guest-layout>
