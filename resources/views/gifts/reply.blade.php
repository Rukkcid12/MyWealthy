<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Balas Kado
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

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
                <div class="p-6 text-gray-900 dark:text-gray-400">

                    <div class="mb-4 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold">Kado yang akan dibalas</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Setelah disimpan, status otomatis berubah menjadi <b>Sudah dibalas</b>.
                            </p>
                        </div>

                        <a href="{{ route('gifts.index', ['tab' => 'received']) }}"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50
                                   dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                            Kembali
                        </a>
                    </div>

                    {{-- Info gift received --}}
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm dark:border-gray-700 dark:bg-gray-700">
                        <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-700">Orang</div>
                                <div class="font-medium">{{ $gift->person->name ?? '-' }}</div>
                                @if (!empty($gift->person?->relationship))
                                    <div class="text-xs text-gray-500 dark:text-gray-700">{{ $gift->person->relationship }}</div>
                                @endif
                            </div>

                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-700">Tipe</div>
                                <div class="font-medium">{{ $gift->giftTypeLabel() }}</div>
                            </div>

                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">Tanggal</div>
                                <div class="font-medium">{{ $gift->gift_date ? $gift->gift_date->format('d/m/Y') : '-' }}</div>
                            </div>

                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-700">Acara</div>
                                <div class="font-medium">{{ $gift->event ?: '-' }}</div>
                            </div>
                        </div>

                        @if (!empty($gift->note))
                            <div class="mt-3 text-xs text-gray-500 dark:text-gray-700">
                                Catatan: <span class="text-gray-700 dark:text-gray-200">{{ $gift->note }}</span>
                            </div>
                        @endif
                    </div>

                    <h3 class="mt-6 text-lg font-semibold">Input kado balasan</h3>

                    <form method="POST" action="{{ route('gifts.reply.store', $gift) }}"
                                class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-3">
                        @csrf

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-medium">Orang (opsional)</label>
                            <select name="gift_person_id"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">(Default: orang yang sama)</option>
                                @foreach ($people as $p)
                                    <option value="{{ $p->id }}" @selected((string)old('gift_person_id') === (string)$p->id)>
                                        {{ $p->name }}{{ $p->relationship ? ' - '.$p->relationship : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">Tipe kado (opsional)</label>
                            <select name="gift_type" class="..." >
                              <option value="">-</option>
                              <option value="cash" @selected(old('gift_type', $gift->gift_type ?? '')==='cash')>Uang</option>
                              <option value="item" @selected(old('gift_type', $gift->gift_type ?? '')==='item')>Barang</option>
                              <option value="service" @selected(old('gift_type', $gift->gift_type ?? '')==='service')>Jasa</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="mb-2 block text-sm font-medium">Tanggal (opsional)</label>
                            <input type="date" name="gift_date" value="{{ old('gift_date', now()->format('Y-m-d')) }}"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        
                        <div>
                            <label class="mb-2 block text-sm font-medium">Nilai estimasi (opsional)</label>
                            <input type="number" min="0" name="estimated_value" value="{{ old('estimated_value') }}"
                                placeholder="contoh: 100000"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-medium">
                                Acara <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
                            </label>
                            <input type="text" name="event" value="{{ old('event') }}" maxlength="191"
                                   placeholder="Ultah / Kondangan / dll"
                                   class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                          dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-medium">
                                Catatan <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
                            </label>
                            <textarea name="note" rows="3"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('note') }}</textarea>
                        </div>

                        <div class="md:col-span-2 flex flex-wrap gap-2">
                            <button type="submit"
                                class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
                                Simpan Balasan
                            </button>

                            <a href="{{ route('gift-people.show', $gift->gift_person_id) }}"
                                class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50
                                       dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                Batal
                            </a>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>
