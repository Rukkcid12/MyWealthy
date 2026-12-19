@php
    $inputStyle = 'block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
        dark:border-gray-600 dark:bg-gray-700 dark:text-white
        focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm';

    $labelStyle = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $buttonPrimary = 'rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white
        hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300
        dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800';

    $buttonSecondary = 'rounded-lg bg-emerald-600 px-5 py-2.5 text-center text-sm font-medium text-white
        hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-300
        dark:bg-emerald-500 dark:hover:bg-emerald-600 dark:focus:ring-emerald-800';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Mutasi per Akun
        </h2>
    </x-slot>


    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">

            {{-- FILTER --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    <form method="GET" action="{{ route('reports.account-mutation') }}"
                        class="grid grid-cols-1 md:grid-cols-4 gap-6">

                        {{-- AKUN --}}
                        <div>
                            <label class="{{ $labelStyle }}">Akun (Opening Balance)</label>

                            <select name="account_id" class="{{ $inputStyle }}">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}" @selected($acc->id == $accountId)>
                                        {{ $acc->label ?? $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- TANGGAL --}}
                        <div>
                            <label class="{{ $labelStyle }}">Tanggal Mulai</label>
                            <input type="date" name="start_date" value="{{ $startDate }}"
                                class="{{ $inputStyle }}">
                        </div>

                        <div>
                            <label class="{{ $labelStyle }}">Tanggal Akhir</label>
                            <input type="date" name="end_date" value="{{ $endDate }}"
                                class="{{ $inputStyle }}">
                        </div>

                        {{-- PAGE SIZE --}}
                        <div>
                            <label class="{{ $labelStyle }}">Page Size</label>
                            <select name="page_size" class="{{ $inputStyle }}">
                                @foreach ([10, 25, 50] as $ps)
                                    <option value="{{ $ps }}" @selected($ps == $pageSize)>
                                        {{ $ps }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-4 flex items-center gap-3">
                            <button class="{{ $buttonPrimary }}">Terapkan</button>
                            <a href="{{ route('reports.account-mutation.export', request()->query()) }}"
                                class="{{ $buttonSecondary }}">Export CSV</a>
                        </div>

                    </form>

                </div>
            </div>



            {{-- RINGKASAN --}}
            {{-- Ringkasan (Menggunakan kartu sederhana tanpa komponen) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                {{-- Akun --}}
                <div class="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Akun</h3>
                    <p class="mt-2 text-xl font-semibold text-gray-900 dark:text-white">
                        {{ $summary['account'] ?? '—' }}
                    </p>
                </div>

                {{-- Saldo Awal --}}
                <div class="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Saldo Awal</h3>
                    <p
                        class="mt-2 text-xl font-semibold
            @if (($summary['opening'] ?? 0) < 0) text-red-500 dark:text-red-400
            @else text-gray-900 dark:text-white @endif">
                        Rp {{ number_format($summary['opening'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>

                {{-- Total Debit --}}
                <div class="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Debit</h3>
                    <p class="mt-2 text-xl font-semibold text-emerald-500">
                        Rp {{ number_format($summary['debit'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>

                {{-- Total Credit --}}
                <div class="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Credit</h3>
                    <p class="mt-2 text-xl font-semibold text-red-500">
                        Rp {{ number_format($summary['credit'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>

                {{-- Saldo Akhir --}}
                <div
                    class="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800 sm:col-span-2 lg:col-span-4">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Saldo Akhir</h3>
                    <p
                        class="mt-2 text-3xl font-bold
            @if (($summary['closing'] ?? 0) < 0) text-red-500 dark:text-red-400
            @else text-gray-900 dark:text-white @endif">
                        Rp {{ number_format($summary['closing'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>

            </div>

            {{-- TABEL MUTASI --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                        Rincian Mutasi
                    </h3>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-left text-gray-500 dark:text-gray-300">
                                        Tanggal</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-left text-gray-500 dark:text-gray-300">
                                        Tipe</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-left text-gray-500 dark:text-gray-300">
                                        Ref</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-left text-gray-500 dark:text-gray-300">
                                        Deskripsi</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-right text-gray-500 dark:text-gray-300">
                                        Debit</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-right text-gray-500 dark:text-gray-300">
                                        Credit</th>
                                    <th
                                        class="px-6 py-3 text-xs font-medium text-right text-gray-500 dark:text-gray-300">
                                        Saldo Berjalan</th>
                                </tr>
                            </thead>

                            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                                @forelse($rows as $r)
                                    <tr
                                        class="@if ($r['type'] === 'Saldo Awal') bg-amber-50 dark:bg-amber-900/20 @endif text-gray-900 dark:text-gray-200">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($r['date'])->format('d M Y') }}
                                        </td>
                                        <td class="px-6 py-4">{{ $r['type'] }}</td>
                                        <td class="px-6 py-4">{{ $r['ref'] }}</td>
                                        <td class="px-6 py-4">{{ $r['desc'] }}</td>
                                        <td class="px-6 py-4 text-right text-emerald-500 font-mono">
                                            Rp {{ number_format($r['debit'], 0, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-4 text-right text-red-500 font-mono">
                                            Rp {{ number_format($r['credit'], 0, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-4 text-right font-semibold font-mono">
                                            Rp {{ number_format($r['running'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7"
                                            class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                            Tidak ada data pada rentang tanggal ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $paginator->onEachSide(1)->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
