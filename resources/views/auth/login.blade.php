<x-guest-layout
    card-title="Masuk ke Ruang Kerja Unit"
    card-subtitle="Akun dikunci berdasarkan Unit Kerja masing-masing agar pengisian kategori risiko antar-unit tetap terisolasi.">
    <x-auth-session-status class="mb-3" :status="session('status')" />

    @if ($errors->any())
        <div class="mb-3 rounded-md border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" x-data="loginForm" @submit="handleSubmit($event)" class="login-form-stack space-y-4">
        @csrf

        <template x-if="clientError">
            <div class="rounded-md border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert" x-text="clientError"></div>
        </template>

        <div class="login-fields-grid space-y-4">
            <div>
                <x-input-label for="email" value="Alamat Email Akun Unit Kerja" />
                <x-text-input id="email" x-ref="emailInput" class="mt-1 block w-full" type="email" name="email" :value="old('email')"
                              placeholder="contoh: ften@itpln.test" required autofocus autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="Kata Sandi" />
                <div class="relative mt-1">
                    <input id="password"
                           x-ref="passwordInput"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           placeholder="Masukkan kata sandi akun unit"
                           required
                           autocomplete="current-password"
                           @keyup="checkCapsLock($event)"
                           @keydown="checkCapsLock($event)"
                           @blur="capsLock = false"
                           class="block min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white pr-12 text-slate-900 placeholder:text-slate-500 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:border-teal-400 dark:focus:ring-teal-400" />
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-pressed="showPassword.toString()"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="absolute inset-y-0 right-0 inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-r-md text-slate-600 transition-colors hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                        <svg x-show="!showPassword" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                        </svg>
                    </button>
                </div>
                <p x-show="capsLock" x-cloak role="status" class="mt-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300">
                    Perhatian: Tombol Caps Lock sedang aktif.
                </p>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <div class="login-remember-row flex flex-wrap items-center justify-between gap-2 pt-1">
            <label for="remember_me" class="inline-flex min-h-[2.75rem] items-center">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900" name="remember">
                <span class="ms-2 text-sm font-medium text-slate-700 dark:text-slate-300">Ingat sesi perangkat ini</span>
            </label>

            @if (Route::has('password.request'))
                <a class="inline-flex min-h-[2.75rem] items-center rounded px-1 text-sm font-semibold text-[#0F766E] underline underline-offset-4 hover:text-teal-800 dark:text-teal-300 dark:hover:text-teal-200" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="login-submit-row pt-2">
            <x-primary-button ::disabled="submitting" class="w-full justify-center">
                <span x-show="!submitting">Masuk ke Sistem Risiko</span>
                <span x-show="submitting" x-cloak>Memverifikasi akun...</span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
