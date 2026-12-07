<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Pengaturan Akun</p>
            <h1 class="mt-1 text-2xl font-bold leading-tight text-slate-950 dark:text-white">
                Profil &amp; Keamanan Kata Sandi
            </h1>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('force_password_change') || auth()->user()->must_change_password)
                <div class="rounded-md border border-amber-400 bg-amber-50 p-4 text-sm font-semibold text-amber-950 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-100" role="alert">
                    Kata sandi sementara wajib diganti sebelum Anda dapat menggunakan fitur lainnya.
                </div>
            @endif

            <div class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
