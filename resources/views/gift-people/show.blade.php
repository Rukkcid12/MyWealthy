<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    {{ $giftPerson->name }}
                </h1>
                @if($giftPerson->relationship)
                    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $giftPerson->relationship }}</div>
                @endif
            </div>

            <div class="flex gap-2">
                <a href="{{ route('gift-people.index') }}"
                   class="rounded-md bg-gray-600 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                    Kembali
                </a>
                <a href="{{ route('gift-people.edit', $giftPerson) }}"
                   class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-6xl sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Ringkasan --}}
            <div class="mb-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Kado diterima dari dia</div>
                            <div class="mt-1 text-2xl font-semibold">{{ $receivedCount }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Kado kamu berikan</div>
                            <div class="mt-1 text-2xl font-semibold">{{ $givenCount }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400">Belum kamu balas</div>
                            <div class="mt-1 text-2xl font-semibold">{{ $notYetCount }}</div>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3 text-sm">
                        <a href="{{ route('gifts.create', ['direction' => 'received', 'person_id' => $giftPerson->id]) }}"
                           class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                            + Catat Kado Diterima dari {{ $giftPerson->name }}
                        </a>
                        <a href="{{ route('gifts.create', ['direction' => 'given', 'person_id' => $giftPerson->id]) }}"
                           class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                            + Catat Kado Diberikan ke {{ $giftPerson->name }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Riwayat --}}
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Riwayat Kado</h2>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Arah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Acara</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Status</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($history as $gift)
                                    <tr>
                                        {{-- Arah --}}
                                        <td class="px-6 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium
                                                {{ $gift->direction === 'given' ? 'bg-indigo-500/20 text-indigo-500' : 'bg-slate-500/20 text-slate-200' }}">
                                                {{ $gift->direction === 'given' ? 'Diberikan' : 'Diterima' }}
                                            </span>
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

                                        {{-- Status --}}
                                        <td class="px-6 py-4 text-sm">
                                            @if($gift->direction === 'received')
                                                @php $replied = $gift->isReplied(); @endphp
                                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium
                                                    {{ $replied ? 'bg-emerald-500/20 text-emerald-500' : 'bg-yellow-500/20 text-yellow-500' }}">
                                                    {{ $gift->statusLabel() }}
                                                </span>

                                                @if ($gift->reply)
                                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                        Dibalas:
                                                        <a href="{{ route('gifts.edit', $gift->reply) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                            {{ $gift->reply->gift_date ? $gift->reply->gift_date->format('d/m/Y') : 'lihat' }}
                                                        </a>
                                                    </div>
                                                @else
                                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                        Balasan untuk: -
                                                    </div>
                                                @endif
                                            @else
                                                @if ($gift->originalGift)
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                                        Balasan untuk:
                                                        <a href="{{ route('gifts.edit', $gift->originalGift) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                            {{ $gift->originalGift->gift_date ? $gift->originalGift->gift_date->format('d/m/Y') : '-' }}
                                                            • {{ $gift->originalGift->event ?: '-' }}
                                                        </a>
                                                    </div>
                                                @else
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">Balasan untuk: -</div>
                                                @endif
                                            @endif
                                        </td>

                                        {{-- Aksi --}}
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            @if ($gift->direction === 'received' && !$gift->reply)
                                                <a href="{{ route('gifts.reply.form', $gift) }}"
                                                   class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                    Balas
                                                </a>
                                            @endif

                                            <a href="{{ route('gifts.edit', $gift) }}"
                                               class="{{ ($gift->direction === 'received' && !$gift->reply) ? 'ml-4' : '' }} text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Belum ada data.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
