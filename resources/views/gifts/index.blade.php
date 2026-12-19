<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Kado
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

            {{-- Ringkasan --}}
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold">Ringkasan Kado</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Status “Sudah dibalas / Belum dibalas” dihitung otomatis dari relasi balasan.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('gift-people.index') }}"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                Orang Kado
                            </a>
                            <a href="{{ route('gifts.create', ['direction' => $tab]) }}"
                                class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">
                                + Tambah
                            </a>
                        </div>
                    </div>

                    {{-- 3 kartu kecil: blend dark mode --}}
                    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Total kado diterima</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $receivedTotal ?? 0 }}
                            </div>
                        </div>

                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Belum dibalas</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $receivedNotYet ?? 0 }}
                            </div>
                        </div>

                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Sudah dibalas</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $receivedReplied ?? 0 }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="mb-6 flex flex-wrap gap-2">
                <a href="{{ route('gifts.index', array_merge(request()->query(), ['tab' => 'received'])) }}"
                    class="rounded-lg px-4 py-2 text-sm font-medium
                           {{ $tab === 'received'
                                ? 'bg-blue-700 text-white hover:bg-blue-800'
                                : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                    Kado Diterima
                </a>

                <a href="{{ route('gifts.index', array_merge(request()->query(), ['tab' => 'given'])) }}"
                    class="rounded-lg px-4 py-2 text-sm font-medium
                           {{ $tab === 'given'
                                ? 'bg-blue-700 text-white hover:bg-blue-800'
                                : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                    Kado Diberikan
                </a>
            </div>

            {{-- Filter --}}
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Filter</h2>

                    <form method="GET" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-5">
                        <input type="hidden" name="tab" value="{{ $tab }}">

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-medium">Orang</label>
                            <select name="person_id"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">Semua orang</option>
                                @foreach ($people as $p)
                                    <option value="{{ $p->id }}" @selected((string) request('person_id') === (string) $p->id)>
                                        {{ $p->name }}{{ $p->relationship ? ' - ' . $p->relationship : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">Tipe</label>
                            <select name="gift_type"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">Semua tipe</option>
                                <option value="Uang" @selected(request('gift_type') === 'Uang')>Uang</option>
                                <option value="Barang" @selected(request('gift_type') === 'Barang')>Barang</option>
                                <option value="Jasa" @selected(request('gift_type') === 'Jasa')>Jasa</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">Status</label>
                            @if ($tab !== 'given')
                                <select name="status"
                                    class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                           dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="">Semua status</option>
                                    <option value="not_yet" @selected(request('status') === 'not_yet')>Belum dibalas</option>
                                    <option value="replied" @selected(request('status') === 'replied')>Sudah dibalas</option>
                                </select>
                            @else
                                <div class="flex h-[42px] items-center rounded-md border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500
                                            dark:border-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    (Tidak ada status)
                                </div>
                            @endif
                        </div>

                        <div class="flex items-end">
                            <button type="submit"
                                class="w-full rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">
                                Terapkan
                            </button>
                        </div>

                        <div class="md:col-span-5">
                            <a href="{{ route('gifts.index', ['tab' => $tab]) }}"
                                class="mt-2 block w-full rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">
                        {{ $tab === 'given' ? 'Riwayat Kado Diberikan' : 'Riwayat Kado Diterima' }}
                    </h2>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Orang</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Acara</th>

                                    {{-- ✅ BARU --}}
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Estimasi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Note</th>

                                    @if ($tab !== 'given')
                                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Status</th>
                                    @else
                                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Balasan Untuk</th>
                                    @endif

                                    <th class="relative px-6 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($gifts as $gift)
                                    <tr>
                                        {{-- Orang --}}
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            <a href="{{ route('gift-people.show', $gift->person) }}"
                                               class="font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                {{ $gift->person->name }}
                                            </a>
                                            @if ($gift->person->relationship)
                                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $gift->person->relationship }}
                                                </div>
                                            @endif
                                        </td>

                                        {{-- Tipe --}}
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $gift->giftTypeLabel() }}
                                        </td>

                                        {{-- Tanggal --}}
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $gift->gift_date ? $gift->gift_date->format('d/m/Y') : '-' }}
                                        </td>

                                        {{-- Acara --}}
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $gift->event ?: '-' }}
                                        </td>

                                        {{-- ✅ Estimasi --}}
                                        <td class="px-6 py-4 text-right text-sm text-gray-500 dark:text-gray-400">
                                            @php
                                                $amt = $gift->estimated_value ?? null;
                                            @endphp

                                            @if (!is_null($amt) && $amt !== '')
                                                Rp {{ number_format((float) $amt, 0, ',', '.') }}
                                            @else
                                                -
                                            @endif
                                        </td>

                                        {{-- ✅ Note --}}
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            @if (!empty($gift->note))
                                                <div class="max-w-[340px] whitespace-normal break-words">
                                                    {{ $gift->note }}
                                                </div>
                                            @else
                                                -
                                            @endif
                                        </td>

                                        {{-- Status / Balasan Untuk --}}
                                        @if ($tab !== 'given')
                                            <td class="px-6 py-4 text-sm">
                                                @php $replied = $gift->isReplied(); @endphp
                                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium
                                                    {{ $replied ? 'bg-emerald-500/20 text-emerald-500' : 'bg-yellow-500/20 text-yellow-500' }}">
                                                    {{ $gift->statusLabel() }}
                                                </span>

                                                @if ($gift->reply)
                                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                        Dibalas: {{ $gift->reply->gift_date ? $gift->reply->gift_date->format('d/m/Y') : '-' }}
                                                    </div>
                                                @endif
                                            </td>
                                        @else
                                            <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                                @if ($gift->originalGift)
                                                    <a href="{{ route('gifts.edit', $gift->originalGift) }}"
                                                       class="text-xs text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                        {{ $gift->originalGift->gift_date ? $gift->originalGift->gift_date->format('d/m/Y') : '-' }}
                                                        • {{ $gift->originalGift->event ?: '-' }}
                                                    </a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        @endif

                                        {{-- Aksi --}}
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            @if ($tab !== 'given' && !$gift->reply)
                                                <a href="{{ route('gifts.reply.form', $gift) }}"
                                                   class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                    Balas
                                                </a>
                                            @endif

                                            <a href="{{ route('gifts.edit', $gift) }}"
                                               class="{{ ($tab !== 'given' && !$gift->reply) ? 'ml-4' : '' }} text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                Edit
                                            </a>

                                            <form action="{{ route('gifts.destroy', $gift) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    onclick="return confirm('Hapus data kado ini?')"
                                                    class="ml-4 text-red-600 hover:text-red-900 dark:text-red-400">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        {{-- ✅ colspan menyesuaikan jumlah kolom --}}
                                        <td colspan="9" class="px-6 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Belum ada data.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($gifts->hasPages())
                        <div class="mt-4">
                            {{ $gifts->links() }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>