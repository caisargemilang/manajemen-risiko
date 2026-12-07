<x-guest-layout
    card-title="Konfirmasi Kata Sandi"
    card-subtitle="Konfirmasikan kata sandi akun Anda sebelum melanjutkan ke tindakan terlindungi.">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2">
            <x-primary-button class="w-full justify-center">
                Konfirmasi Akses
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
