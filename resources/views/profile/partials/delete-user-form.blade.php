<section class="space-y-6">
    <header>
        <h2 class="text-lg font-semibold text-slate-900">
            Nonaktifkan / Hapus Akun
        </h2>

        <p class="mt-1 text-sm text-slate-600">
            Setelah akun dihapus, sesi aktif akan berakhir dan akun tidak lagi dapat digunakan untuk masuk ke Sistem Inventory.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable maxWidth="md">
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold text-slate-900">
                Yakin ingin menghapus akun Anda?
            </h2>

            <p class="mt-2 text-sm text-slate-600">
                Masukkan kata sandi akun Anda untuk mengonfirmasi penghapusan akun secara permanen dari sesi operasional.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="Kata Sandi Konfirmasi" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1.5 block w-full"
                    placeholder="Masukkan kata sandi saat ini"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Ya, Hapus Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
