<x-guest-layout
    card-title="Pemulihan Kata Sandi"
    card-subtitle="Masukkan alamat email institusi terdaftar untuk menerima tautan pengaturan ulang kata sandi.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email Institusi" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" placeholder="contoh: kr01@itpln.test" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a href="{{ route('login') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-semibold text-[#0F766E] underline underline-offset-4 hover:text-teal-800 dark:text-teal-300 dark:hover:text-teal-200">
                Kembali ke halaman masuk
            </a>

            <x-primary-button>
                Kirim Tautan Pemulihan
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
