<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Otoritas Akses Pimpinan Unit Kerja · Struktur Organisasi 2026</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">Kelola Akun Login Kepala Bagian / Pimpinan Unit Kerja</h1>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">Akun login dikhususkan bagi Kepala Bagian / Pimpinan Unit Kerja (Biru, Hijau, Cokelat Muda) sesuai Bagan Struktur Organisasi ITPLN Tahun 2026. Setiap unit mengelola datanya secara mandiri.</p>
            </div>
            <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Total {{ $totalUnitAccounts ?? $units->total() }} akun unit terdaftar</p>
        </div>
    </x-slot>

    <div x-data="{ clientError: '' }"
         @account-reset-error.window="clientError = $event.detail"
         class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('ok'))
            <div class="rounded-md border border-teal-300 bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-950 dark:border-teal-700 dark:bg-teal-950/50 dark:text-teal-100" role="status">
                {{ session('ok') }}
            </div>
        @endif
        @if ($errors->any() || session('password_reset_error_message'))
            <div class="rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert">
                {{ session('password_reset_error_message') ?: $errors->first() }}
            </div>
        @endif
        <template x-if="clientError">
            <div class="rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert" x-text="clientError"></div>
        </template>

        <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-6" aria-labelledby="tambah-akun-heading">
            <h2 id="tambah-akun-heading" class="text-base font-bold text-slate-950 dark:text-white">Buat Akun Login Kepala Bagian / Pimpinan Unit Baru</h2>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Akun baru wajib mengganti kata sandi sementara saat masuk pertama kali.</p>

            <form method="POST" action="{{ route('admin.accounts.store') }}" x-data="{ saving: false }" @submit="saving = true" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <x-input-label for="acc_risk_unit_id" value="Unit Kerja yang Dikunci pada Akun Ini" />
                    <select id="acc_risk_unit_id" name="risk_unit_id" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Buat / sesuaikan otomatis dari Nama Akun di bawah</option>
                        @foreach ($riskUnits as $ru)
                            <option value="{{ $ru->id }}" @selected((string) old('risk_unit_id') === (string) $ru->id)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="acc_name" value="Nama Jabatan / Pimpinan Unit Kerja" />
                    <x-text-input id="acc_name" name="name" :value="old('name')" required maxlength="255" placeholder="Contoh: Kepala Bagian BPSR" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="acc_email" value="Alamat Email Institusi" />
                    <x-text-input id="acc_email" type="email" name="email" :value="old('email')" required placeholder="bpsr@itpln.test" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="acc_password" value="Kata Sandi Awal" />
                    <x-text-input id="acc_password" type="password" name="password" required autocomplete="new-password" placeholder="Min. 12 karakter (huruf besar/kecil, angka, simbol)" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="acc_password_confirmation" value="Konfirmasi Kata Sandi Awal" />
                    <x-text-input id="acc_password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ketik ulang kata sandi awal" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-2">
                    <x-primary-button ::disabled="saving">
                        <span x-show="!saving">Buat Akun Unit Kerja</span>
                        <span x-show="saving" x-cloak>Menyimpan akun...</span>
                    </x-primary-button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-[#111B27]" aria-labelledby="daftar-akun-heading">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="daftar-akun-heading" class="text-base font-bold text-slate-950 dark:text-white">Daftar Akun Unit Kerja Terdaftar (Organisasi 2026)</h2>
                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">Menampilkan {{ $units->count() }} dari {{ $units->total() }} akun (halaman {{ $units->currentPage() }} dari {{ $units->lastPage() }}).</p>
                </div>
                <form method="GET" action="{{ route('admin.accounts.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="acc_search" class="sr-only">Cari nama unit, kode, atau email</label>
                    <input id="acc_search" type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama, kode, atau email..." class="min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 sm:w-64">
                    <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                        Cari
                    </button>
                    @if (! empty($search))
                        <a href="{{ route('admin.accounts.index') }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[54rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-700 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3">Akun Pimpinan &amp; Email</th>
                            <th class="px-4 py-3">Unit Kerja Terkunci</th>
                            <th class="px-5 py-3">Atur Ulang Kata Sandi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($units as $unit)
                            <tr class="align-top">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $unit->name }}</p>
                                    <p class="font-mono text-xs text-slate-600 dark:text-slate-300">{{ $unit->email }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <form method="POST" action="{{ route('admin.accounts.unit.update', $unit) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="name" value="{{ $unit->name }}">
                                        <select name="risk_unit_id" aria-label="Unit Kerja untuk {{ $unit->name }}" class="min-h-[2.5rem] w-full max-w-xs rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                            @foreach ($riskUnits as $ru)
                                                <option value="{{ $ru->id }}" @selected((int) $unit->risk_unit_id === (int) $ru->id)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="inline-flex min-h-[2.5rem] items-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                            Kunci Unit
                                        </button>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5">
                                    <form method="POST"
                                          action="{{ route('admin.accounts.password.reset', $unit) }}"
                                          x-data="{
                                              pwd: '',
                                              confirm: '',
                                              rowErr: @js((int) session('password_reset_error_user_id') === (int) $unit->id ? (session('password_reset_error_message') ?: $errors->first()) : ''),
                                              validateReset(e) {
                                                  this.rowErr = '';
                                                  if (this.pwd !== this.confirm) {
                                                      e.preventDefault();
                                                      this.rowErr = 'Konfirmasi kata sandi tidak cocok.';
                                                      $dispatch('account-reset-error', this.rowErr);
                                                      return;
                                                  }
                                                  if (this.pwd.length < 12) {
                                                      e.preventDefault();
                                                      this.rowErr = 'Kata sandi harus terdiri dari sedikitnya 12 karakter.';
                                                      $dispatch('account-reset-error', this.rowErr);
                                                      return;
                                                  }
                                                  $dispatch('account-reset-error', '');
                                              }
                                          }"
                                          @submit="validateReset($event)"
                                          class="space-y-1.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="page" value="{{ request('page') }}">
                                        <input type="hidden" name="q" value="{{ $search ?? '' }}">
                                        <div class="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                                            <x-text-input type="password" name="password" x-model="pwd" @input="rowErr = ''" required autocomplete="new-password" placeholder="Sandi baru (min. 12)" aria-label="Kata sandi baru untuk {{ $unit->name }}" class="text-xs" />
                                            <x-text-input type="password" name="password_confirmation" x-model="confirm" @input="rowErr = ''" required autocomplete="new-password" placeholder="Ulangi sandi baru" aria-label="Konfirmasi kata sandi baru untuk {{ $unit->name }}" class="text-xs" />
                                            <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                Simpan Sandi
                                            </button>
                                        </div>
                                        <p x-cloak x-show="rowErr" x-text="rowErr" role="alert" class="text-xs font-semibold text-rose-700 dark:text-rose-400"></p>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-600 dark:text-slate-300">
                                    Belum ada akun unit kerja terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($units->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5 dark:border-slate-800 sm:px-6">
                    {{ $units->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
