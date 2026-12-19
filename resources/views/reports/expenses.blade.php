@php
    $inputStyle = 'block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm';
    $labelStyle = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $buttonPrimary = 'rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800';
    $buttonSecondary = 'rounded-lg bg-gray-600 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-gray-300 dark:bg-gray-500 dark:hover:bg-gray-600 dark:focus:ring-gray-800';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Report • Pengeluaran (Semua User)
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">

            {{-- FILTER BAR --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 sm:grid-cols-8 gap-4">
                        <div>
                            <label class="{{ $labelStyle }}">Dari Tanggal</label>
                            <input type="date" name="start_date" value="{{ request('start_date', $start) }}" class="{{ $inputStyle }}">
                        </div>

                        <div>
                            <label class="{{ $labelStyle }}">Sampai Tanggal</label>
                            <input type="date" name="end_date" value="{{ request('end_date', $end) }}" class="{{ $inputStyle }}">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $labelStyle }}">Kategori</label>
                            <select name="expense_type" class="{{ $inputStyle }}">
                                <option value="all" {{ (string)request('expense_type', $typeId)==='all' ? 'selected' : '' }}>Semua</option>
                                @foreach($expenseTypes as $t)
                                    <option value="{{ $t->id }}" {{ (string)$t->id === (string)$typeId ? 'selected' : '' }}>
                                        {{ $t->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelStyle }}">Per Halaman</label>
                            <select name="page_size" class="{{ $inputStyle }}">
                                @foreach([10,25,50,100] as $n)
                                    <option value="{{ $n }}" {{ (int)$perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 flex items-end gap-3">
                            <button class="{{ $buttonPrimary }} w-full sm:w-auto">Terapkan</button>
                            <a href="#history" class="{{ $buttonSecondary }} w-full sm:w-auto">Ke Riwayat</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- TOP 10 --}}
            <div id="top10" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Top 10 Pengeluaran (per Jenis)</h2>
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            Total Periode: <span class="font-semibold">Rp {{ number_format($sumAllExpenses,2,',','.') }}</span>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">#</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Kategori</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase">Total</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase">Rata-rata</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase">Transaksi</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase">% Periode</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-800">
                                @php $i=1; @endphp
                                @forelse($top10 as $r)
                                    @php $pct = $sumAllExpenses>0 ? ($r->total/$sumAllExpenses*100) : 0; @endphp
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $i++ }}</td>
                                        <td class="px-6 py-4 text-gray-900 dark:text-gray-100">{{ $r->label }}</td>
                                        <td class="px-6 py-4 text-right font-mono text-gray-600 dark:text-gray-400">
                                            Rp {{ number_format($r->total,2,',','.') }}
                                        </td>
                                        
                                        <td class="px-6 py-4 text-right font-mono text-gray-600 dark:text-gray-400">
                                            Rp {{ number_format($r->avg_amount,2,',','.') }}
                                        </td>
                                        
                                        <td class="px-6 py-4 text-right font-mono text-gray-600 dark:text-gray-400">
                                            {{ $r->trx_count }}
                                        </td>
                                        <td class="px-6 py-4 text-right font-mono text-gray-600 dark:text-gray-400">{{ number_format($pct,2) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">Tidak ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Jika kategori dipilih, Top 10 akan mengikuti filter tersebut (bisa hanya 1 jenis).
                    </p>
                </div>
            </div>

            {{-- RIWAYAT --}}
            <div id="history" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Riwayat Pengeluaran</h2>
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            Total: <span class="font-semibold">Rp {{ number_format($sumHistory,2,',','.') }}</span>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Deskripsi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Jenis</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Akun</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-300">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-800">
                                @forelse($history as $r)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                            {{ \Carbon\Carbon::parse($r->txn_date)->format('Y-m-d') }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-gray-100">{{ $r->title }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $r->type_name }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $r->account_name }}</td>
                                        <td class="px-6 py-4 text-right font-mono text-sm text-red-600 dark:text-red-400">
                                            Rp {{ number_format($r->amount,2,',','.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">Tidak ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $history->withQueryString()->onEachSide(1)->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
