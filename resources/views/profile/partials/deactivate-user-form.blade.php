<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Nonaktifkan akun</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Anda tidak dapat masuk setelah akun dinonaktifkan. Data profil dan seluruh riwayat keuangan tetap tersimpan.
            Hubungi administrator untuk mengaktifkan akun kembali.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deactivation')"
    >Nonaktifkan akun</x-danger-button>

    <x-modal name="confirm-user-deactivation" :show="$errors->userDeactivation->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.deactivate') }}" class="p-6">
            @csrf
            @method('patch')

            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Nonaktifkan akun Anda?</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Sesi Anda akan diakhiri. Data keuangan tetap tersimpan. Masukkan kata sandi untuk konfirmasi.
            </p>

            <div class="mt-6">
                <x-input-label for="deactivation-password" value="Kata sandi" class="sr-only" />
                <x-text-input
                    id="deactivation-password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="Kata sandi"
                />
                <x-input-error :messages="$errors->userDeactivation->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-danger-button class="ms-3">Nonaktifkan akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
