<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Edit Kado
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">

            {{-- Error summary --}}
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="mb-4 flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold">Form Edit</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Perbarui data kado. Status balasan dihitung otomatis.
                            </p>
                        </div>

                        <a href="{{ route('gifts.index', ['tab' => ($gift->direction ?? 'received')]) }}"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50
                                   dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                            Kembali
                        </a>
                    </div>

                    
                    {{-- Info linking --}}
                    @if ($gift->direction === 'received')
                        @if ($gift->reply)
                            <div class="mb-4 rounded-lg bg-emerald-500/10 p-4 text-sm text-emerald-400">
                                Sudah dibalas.
                                <a href="{{ route('gifts.edit', $gift->reply) }}"
                                   class="font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                    Edit balasan
                                </a>
                            </div>
                        @else
                            <div class="mb-4 rounded-lg bg-yellow-500/10 p-4 text-sm text-yellow-400">
                                Belum dibalas.
                                <a href="{{ route('gifts.reply.form', $gift) }}"
                                   class="font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                    Buat balasan
                                </a>
                            </div>
                        @endif
                    @else
                        @if ($gift->originalGift)
                            <div class="mb-4 rounded-lg bg-indigo-500/10 p-4 text-sm text-indigo-300">
                                Ini adalah balasan untuk:
                                <a href="{{ route('gifts.edit', $gift->originalGift) }}"
                                   class="font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">
                                    {{ $gift->originalGift->gift_date ? $gift->originalGift->gift_date->format('d/m/Y') : '-' }}
                                    • {{ $gift->originalGift->event ?: '-' }}
                                </a>
                            </div>
                        @endif
                    @endif

<form method="POST" action="{{ route('gifts.update', $gift) }}" class="space-y-6">
                        @csrf
                        @method('PUT')

                        @include('gifts._form', [
                            'gift' => $gift,
                            'direction' => $gift->direction
                        ])
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
