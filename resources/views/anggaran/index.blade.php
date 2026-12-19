@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-8 text-gray-900 dark:text-gray-100">
        {{-- Header --}}
        <div class="mb-6">
            <h1 class="text-2xl md:text-3xl font-bold">Pengelolaan Anggaran Bulanan</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Gunakan formulir ini untuk menetapkan plafon anggaran per
                kategori.</p>
        </div>

        {{-- Filter Period --}}
        <form method="GET" class="mb-6">
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 flex flex-wrap items-center gap-3">
                    <span class="font-medium text-gray-800 dark:text-gray-200">Atur Anggaran untuk Periode:</span>

                    {{-- Select Bulan --}}
                    <div class="relative flex-1 min-w-[120px]">
                        <select name="month"
                            class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (range(1, 12) as $m)
                                <option value="{{ $m }}" {{ (int) $month === (int) $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Select Tahun --}}
                    <div class="relative flex-1 min-w-[100px]">
                        <select name="year"
                            class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (range(now()->year - 2, now()->year + 5) as $y)
                                <option value="{{ $y }}" {{ (int) $year === (int) $y ? 'selected' : '' }}>
                                    {{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button
                        class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-medium focus:outline-none focus:ring-4 focus:ring-indigo-500 dark:bg-indigo-600 dark:hover:bg-indigo-700 dark:focus:ring-indigo-800">
                        Tampilkan
                    </button>
                </div>
            </div>
        </form>

        {{-- Main Card --}}
        <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
            <div class="p-6">
                {{-- Alert success (opsional) --}}
                @if (session('success'))
                    <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500">
                        {{ session('success') }}
                    </div>
                @endif

                <form action="{{ route('anggaran.store') }}" method="POST" id="form-anggaran" class="space-y-6">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="year" value="{{ $year }}">

                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        {{ $categories->count() }} kategori untuk
                        <span class="text-gray-900 dark:text-gray-100 font-medium">
                            {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }} {{ $year }}
                        </span>
                    </div>

                    {{-- Grid 2 kolom --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($categories as $cat)
                            @php
                                $label =
                                    isset($labelColumn) && $labelColumn
                                        ? $cat->{$labelColumn} ?? 'Kategori #' . $cat->id
                                        : $cat->name ?? ($cat->title ?? 'Kategori #' . $cat->id);
                                $existingAmount = optional($existing->get($cat->id))->amount;
                                $prefill =
                                    $existingAmount !== null ? number_format((int) $existingAmount, 0, ',', '.') : '';
                            @endphp

                            <div>
                                <label
                                    class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">{{ $label }}</label>
                                <div class="flex">
                                    <span
                                        class="inline-flex items-center justify-center px-3 min-w-[44px]
                                           rounded-l-md border border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm select-none">Rp</span>
                                    <input type="text" name="anggaran[{{ $cat->id }}]"
                                        value="{{ old('anggaran.' . $cat->id, $prefill) }}" inputmode="numeric"
                                        class="format-angka flex-1 rounded-r-md border border-l-0 border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white
                                           px-3 py-2.5 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                           font-mono tabular-nums">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Total + Submit Buttons --}}
                    <div class="flex items-center justify-between gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Total Anggaran Bulan Ini:
                            <span id="preview-total" class="font-semibold text-gray-900 dark:text-gray-100">Rp 0</span>
                        </div>
                        <div class="flex gap-2">
                            <button id="btn-clear" type="button"
                                class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-sm hover:bg-gray-100 dark:hover:bg-gray-600">
                                Kosongkan Semua
                            </button>
                            <button id="btn-zeros" type="button"
                                class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-sm hover:bg-gray-100 dark:hover:bg-gray-600">
                                Set 0 untuk Kosong
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-medium focus:outline-none focus:ring-4 focus:ring-indigo-500 dark:bg-indigo-600 dark:hover:bg-indigo-700 dark:focus:ring-indigo-800">
                                Simpan Anggaran
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== Scripts ===== --}}
    <script>
        (function() {
            const inputs = Array.from(document.querySelectorAll('.format-angka'));
            const toDigits = (s) => (s || '').toString().replace(/[^\d]/g, '');
            const fmtID = (n) => n ? new Intl.NumberFormat('id-ID').format(Number(n)) : '';
            const sum = (arr) => arr.reduce((a, b) => a + b, 0);

            function formatInput(el) {
                el.value = fmtID(toDigits(el.value));
            }

            function updateTotal() {
                const total = inputs.map(i => Number(toDigits(i.value) || 0)).reduce((a, b) => a + b, 0);
                document.getElementById('preview-total').textContent = 'Rp ' + fmtID(total);
            }
            inputs.forEach(el => {
                formatInput(el);
                el.addEventListener('input', () => {
                    formatInput(el);
                    updateTotal();
                });
                el.addEventListener('focus', () => el.select());
            });
            updateTotal();

            function clearAll() {
                inputs.forEach(i => i.value = '');
                updateTotal();
            }

            function setZeros() {
                inputs.forEach(i => {
                    if (!toDigits(i.value)) i.value = '0';
                    formatInput(i);
                });
                updateTotal();
            }
            document.getElementById('btn-clear')?.addEventListener('click', clearAll);
            document.getElementById('btn-zeros')?.addEventListener('click', setZeros);
        })();
    </script>
@endsection
