<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Orang Kado
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            {{-- Notifikasi --}}
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Card: Search + Add --}}
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">Daftar Orang</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Simpan nama & hubungan. Riwayat kado akan otomatis terhubung.
                            </p>
                        </div>

                        <div class="flex gap-2">
                            <a href="{{ route('gifts.index') }}"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                Kembali ke Kado
                            </a>
                            <a href="{{ route('gift-people.create') }}"
                                class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">
                                + Tambah Orang
                            </a>
                        </div>
                    </div>

                    <form method="GET" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-6">
                        <div class="md:col-span-5">
                            <input type="text" name="q" value="{{ request('q') }}"
                                placeholder="Cari nama..."
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div class="md:col-span-1">
                            <button
                                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
                                Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card: Table --}}
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Orang Kado</h2>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Nama
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Hubungan
                                    </th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($people as $p)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            <a href="{{ route('gift-people.show', $p) }}"
                                                class="font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                {{ $p->name }}
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $p->relationship ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <a href="{{ route('gift-people.edit', $p) }}"
                                                class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                Edit
                                            </a>

                                            <form action="{{ route('gift-people.destroy', $p) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    onclick="return confirm('Hapus orang ini? Semua riwayat kado terkait juga akan terhapus.')"
                                                    class="ml-4 text-red-600 hover:text-red-900 dark:text-red-400">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Belum ada data orang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($people->hasPages())
                        <div class="mt-4">
                            {{ $people->links() }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
