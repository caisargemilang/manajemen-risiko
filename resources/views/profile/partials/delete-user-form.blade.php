<section class="space-y-4">
    <header>
        <h2 class="text-base font-bold text-slate-950 dark:text-white">
            Penghapusan Akun
        </h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Menghapus akun akan menghapus permanen seluruh data risiko yang tercatat di bawah akun ini. Ekspor Buku Unit ke Excel terlebih dahulu sebelum melanjutkan.
        </p>
    </header>

    <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        Hapus Akun
    </x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 dark:bg-[#111B27]">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-slate-950 dark:text-white">
                Konfirmasi penghapusan akun permanen
            </h2>

            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun beserta seluruh entri risiko terkait.
            </p>

            <div class="mt-5">
                <x-input-label for="delete_account_password" value="Kata Sandi Konfirmasi" />
                <x-text-input id="delete_account_password" name="password" type="password" class="mt-1 block w-full sm:w-3/4" placeholder="Masukkan kata sandi Anda" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Hapus Permanen
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
