<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Jenis Pemasukan
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="crud()">

                    {{-- Menampilkan notifikasi sukses atau error --}}
                    @if (session('status'))
                        <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500" role="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                        <!-- Kolom Form Tambah -->
                        <div class="lg:col-span-1">
                            <h2 class="text-lg font-semibold">+ Tambah Jenis Pemasukan</h2>
                            <form method="POST" action="{{ route('pemasukan.jenis.store') }}" class="mt-4 space-y-4">
                                @csrf
                                {{-- Input: Name --}}
                                <div>
                                    <label for="name"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama
                                        Jenis Pemasukan<span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                                        class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                        placeholder="Gaji" required>
                                </div>

                                {{-- Input: Description --}}
                                <div>
                                    <label for="description"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi
                                    </label>
                                    <textarea name="description" id="description" rows="4"
                                        class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400">{{ old('description') }}</textarea>
                                </div>
                                
                                <button type="submit"
                                    class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
                                    Simpan
                                </button>
                            </form>
                        </div>

                        <!-- Kolom Daftar Tabel -->
                        <div class="lg:col-span-2">
                            <h2 class="text-lg font-semibold">Daftar Jenis Pemasukan</h2>
                            <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                                Nama </th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                                Deskripsi</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                                Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                        @forelse ($incomeTypes as $item)
                                            <tr>
                                                <td
                                                    class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                                    {{ $item->name }}</td>
                                                <td
                                                    class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                                    {{ $item->description ?? '-' }}</td>
                                                <td class="whitespace-nowrap px-6 py-4 text-center text-sm font-medium">
                                                    <button @click="openEditModal({{ json_encode($item) }})"
                                                        class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300">Edit</button>
                                                    <button @click="openDeleteModal({{ $item->id }})"
                                                        class="ml-4 text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300">Hapus</button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3"
                                                    class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                                    Belum ada data jenis pemasukan.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($incomeTypes->hasPages())
                                <div class="mt-4">
                                    {{ $incomeTypes->links() }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Modal untuk Edit -->
                    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
                        style="display: none;">
                        <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75"></div>
                        <div class="flex min-h-screen items-center justify-center">
                            <div x-show="editModalOpen" @click.outside="editModalOpen = false"
                                class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-gray-100"
                                    id="modal-title">Edit Jenis Pemasukan</h3>
                                <form :action="`/pemasukan/jenis/${editingItem.id}`" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="mt-4 space-y-4">
                                        <div>
                                            <label for="name" class="mb-2 block text-sm font-medium">Nama</label>
                                            <input type="text" name="name" id="edit_name"
                                                x-model="editingItem.name" required
                                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        </div>
                                        <div>
                                            <label for="edit_description" class="mb-2 block text-sm font-medium">Deskripsi</label>
                                            <textarea name="description" id="edit_description" rows="4" x-model="editingItem.description"
                                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                                        </div>                                 
                                    </div>
                                    <div class="mt-6 flex justify-end space-x-2">
                                        <button type="button" @click="editModalOpen = false"
                                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                            Batal
                                        </button>
                                        <button type="submit"
                                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm text-white hover:bg-blue-800">
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal untuk Hapus -->
                    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
                        style="display: none;">
                        <div class="flex min-h-screen items-center justify-center">
                            <div x-show="deleteModalOpen" @click.outside="deleteModalOpen = false"
                                class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-gray-100">Hapus Jenis Pemasukan</h3>
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Apakah Anda yakin ingin
                                    menghapus data ini? Tindakan ini tidak dapat dibatalkan.</p>
                                <form :action="`/pemasukan/jenis/${deletingItemId}`" method="POST"
                                    class="mt-6 flex justify-end space-x-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" @click="deleteModalOpen = false"
                                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Ya,
                                        Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script>
        function crud() {
            return {
                editModalOpen: false,
                deleteModalOpen: false,
                editingItem: {},
                deletingItemId: null,
                openEditModal(item) {
                    this.editingItem = JSON.parse(JSON.stringify(item));
                    this.editModalOpen = true;
                },
                openDeleteModal(id) {
                    this.deletingItemId = id;
                    this.deleteModalOpen = true;
                }
            }
        }
    </script>
</x-app-layout>
