@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    @php
        // Helper untuk tampilan
        $cardStyle = 'bg-white dark:bg-gray-800 p-6 shadow-sm border border-gray-200 dark:border-gray-700 rounded-2xl';
        $inputStyle =
            'w-full rounded-md border-gray-300 bg-white text-sm text-gray-700 focus:border-teal-500 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300';
        $labelStyle = 'block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1';
        $userLabel =
            $uid === 'all'
                ? 'Semua User'
                : optional($users->firstWhere('id', (int) $uid))->name . ' (ID: ' . (int) $uid . ')';

        // Helper untuk format angka ringkas (untuk heatmap tahunan)
        if (!function_exists('format_compact')) {
            function format_compact($n)
            {
                if ($n < 1000) {
                    return number_format($n);
                }
                if ($n < 1000000) {
                    return round($n / 1000, 1) . 'rb';
                }
                return round($n / 1000000, 1) . 'jt';
            }
        }
    @endphp

<div id="overview">
    <div class="mwHeading">
        <div><h1>Ringkasan keuangan</h1>
        <p>{{ $uid === 'all' ? 'Semua anggota' : $userLabel }} · {{ $mode === 'year' ? $ySel : Carbon\Carbon::create($ySel,$mSel,1)->locale('id')->translatedFormat('F Y') }}</p></div>
        <details class="mwFilter">
            <summary><i class="mw-icon icon-calendar3"></i> Filter periode <i class="mw-icon icon-chevron-down"></i></summary>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                <div><label for="mode" class="{{ $labelStyle }}">Mode Waktu</label><select name="mode" id="mode"
                        class="{{ $inputStyle }}" onchange="this.form.submit()">
                        <option value="month" {{ $mode === 'month' ? 'selected' : '' }}>Bulanan</option>
                        <option value="year" {{ $mode === 'year' ? 'selected' : '' }}>Tahunan</option>
                    </select></div>
                <div><label for="uid" class="{{ $labelStyle }}">Anggota</label><select name="uid" id="uid"
                        class="{{ $inputStyle }}">
                        <option value="all" {{ $uid === 'all' ? 'selected' : '' }}>Semua anggota</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ (string) $uid === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label for="y" class="{{ $labelStyle }}">Tahun</label><select name="y" id="y"
                        class="{{ $inputStyle }}">
                        @for ($y = now()->year - 5; $y <= now()->year + 1; $y++)
                            <option value="{{ $y }}" {{ (int) $ySel === $y ? 'selected' : '' }}>
                                {{ $y }}</option>
                        @endfor
                    </select>
                </div>
                @if ($mode === 'month')
                    <div><label for="m" class="{{ $labelStyle }}">Bulan</label><select name="m"
                            id="m" class="{{ $inputStyle }}">
                            @for ($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ (int) $mSel === $i ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create(null, $i, 1)->locale('id')->isoFormat('MMMM') }}</option>
                            @endfor
                        </select></div>
                @endif
                <div class="flex items-end"><button type="submit"
                        class="w-full rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 shadow-sm transition-colors">Terapkan</button>
                </div>
            </form>

        </details>
    </div>
    <div class="mwMetrics">
    @foreach([['Saldo terkini','wallet2',$totalBalance],['Pemasukan','arrow-down-left',$totalIncome],['Pengeluaran','arrow-up-right',$totalExpense],['Aset bersih','layers',$netWorth]] as [$label,$icon,$amount])
        <article><div><i class="mw-icon icon-{{ $icon }}"></i>{{ $label }}</div>
        <strong>Rp {{ number_format($amount ?? 0,0,',','.') }}</strong></article>
    @endforeach
    </div>
    <div class="mwCharts grid grid-cols-1 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <section class="{{ $cardStyle }}">
                <h3>Arus kas <small>{{ $ySel }}</small></h3>
                <div style="position:relative;height:290px"><canvas id="lineBudget"></canvas></div>
            </section>
        </div>
        <div class="xl:col-span-1">
                <div class="{{ $cardStyle }}">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">
                        Komposisi saldo
                    </h3>

                    @if (collect($pieValues)->sum() > 0)

                        {{-- Chart --}}
                        <div class="w-full max-w-[164px] h-[164px] mx-auto mb-4">
                            <canvas id="pieAccount" class="aspect-square"></canvas>
                        </div>

                        {{-- Legend --}}
                        <ul id="pieAccountLegend" class="space-y-2">
                        </ul>

                    @else
                        <div class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                            Tidak ada data saldo.
                        </div>
                    @endif
                </div>

        </div>
    </div>
    <div class="mwMetrics mwMore">
                <div class="{{ $cardStyle }}">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Pengeluaran per hari</h3>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">Rp
                        {{ number_format($burnRateDaily ?? 0, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Cadangan untuk <span
                            class="font-semibold">{{ number_format($daysCashOnHand ?? 0) }} hari</span></p>
                </div>
                <div class="{{ $cardStyle }}">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Pengeluaran per bulan</h3>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">Rp
                        {{ number_format($burnRateMonthly ?? 0, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Cadangan untuk <span
                            class="font-semibold">{{ number_format($monthsCashOnHand ?? 0) }} bulan</span></p>
                </div>
                <div class="{{ $cardStyle }}">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Sisa piutang</h3>
                    <p class="mt-2 text-2xl font-bold text-emerald-500">Rp
                        {{ number_format($assetsReceivable ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="{{ $cardStyle }}">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Sisa utang</h3>
                    <p class="mt-2 text-2xl font-bold text-red-500">Rp {{ number_format($totalDebt ?? 0, 0, ',', '.') }}
                    </p>
                </div>

    </div>
                {{-- KONDISI UNTUK HEATMAPS --}}
                @if ($mode === 'year')
                    <div class="{{ $cardStyle }}">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">Heatmap Pengeluaran Tahunan
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-center text-xs">
                                <thead>
                                    <tr class="text-gray-600 dark:text-gray-400">
                                        <th class="p-2 font-semibold">Tahun</th>
                                        @for ($m = 1; $m <= 12; $m++)
                                            <th class="p-2 font-normal">
                                                {{ \Carbon\Carbon::create(null, $m, 1)->isoFormat('MMM') }}</th>
                                        @endfor
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (range($ySel - 4, $ySel) as $year)
                                        <tr>
                                            <td class="p-1 font-semibold text-gray-700 dark:text-gray-300">
                                                {{ $year }}</td>
                                            @for ($month = 1; $month <= 12; $month++)
                                                @php
                                                    $value = $yearlyHeatmapData[$year][$month] ?? 0;
                                                    $intensity =
                                                        $maxYearlyExpense > 0
                                                            ? ($value / $maxYearlyExpense) * 0.9 + 0.1
                                                            : 0;
                                                    $bgColor = 'transparent';
                                                    $textColor = 'text-transparent'; // Sembunyikan teks jika 0
                                                    if ($value > 0) {
                                                        $bgColor = 'rgba(239, 68, 68, ' . $intensity . ')';
                                                        $textColor =
                                                            $intensity > 0.6
                                                                ? 'text-white'
                                                                : 'text-gray-800 dark:text-gray-200';
                                                    }
                                                @endphp
                                                <td class="p-1"
                                                    title="{{ $year }}-{{ $month }}: Rp {{ number_format($value) }}">
                                                    <div class="rounded-md h-8 flex items-center justify-center font-semibold {{ $textColor }}"
                                                        style="background-color: {{ $bgColor }};">
                                                        {{ $value > 0 ? format_compact($value) : '' }}
                                                    </div>
                                                </td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    {{-- mode === 'month' --}}
                    <div class="{{ $cardStyle }}">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">Heatmap Pengeluaran Harian —
                            {{ \Carbon\Carbon::create($heatmapMeta['year'], $heatmapMeta['month'], 1)->isoFormat('MMMM Y') }}
                        </h3>
                        <div id="heatmapGrid"></div>
                    </div>
                @endif
        {{-- PIE PENGELUARAN & PEMASUKAN --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="{{ $cardStyle }}">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">
                    Komposisi Pengeluaran
                </h3>

                @if (!empty($pieExpenseRows))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">

                        {{-- Chart --}}
                        <div class="w-full max-w-[260px] mx-auto">
                            <canvas id="pieExpense" class="aspect-square"></canvas>
                        </div>

                        {{-- Legend --}}
                        <ul id="pieExpenseLegend" class="space-y-2">
                        </ul>

                    </div>
                @else
                    <div class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada data pengeluaran.
                    </div>
                @endif
            </div>
            <div class="{{ $cardStyle }}">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">
                    Komposisi Pemasukan
                </h3>

                @if (!empty($pieIncomeRows))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">

                        {{-- Chart --}}
                        <div class="w-full max-w-[260px] mx-auto">
                            <canvas id="pieIncome" class="aspect-square"></canvas>
                        </div>

                        {{-- Legend --}}
                        <ul id="pieIncomeLegend" class="space-y-2">
                        </ul>

                    </div>
                @else
                    <div class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada data pemasukan.
                    </div>
                @endif
            </div>
        </div>

        {{-- BARISAN TERAKHIR - PERBANDINGAN ANGGARAN (Hanya mode bulan) --}}
        @if ($mode === 'month' && !empty($budgetComparisonData))
            <div class="{{ $cardStyle }}">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-gray-200">Perbandingan Anggaran vs Realisasi
                    per Jenis</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    {{-- Kolom Kiri untuk Grafik --}}
                    <div>
                        <div id="budgetComparisonChartContainer" class="relative">
                            <canvas id="budgetComparisonChart"></canvas>
                        </div>
                    </div>
                    {{-- Kolom Kanan untuk Tabel Legenda --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                                <tr>
                                    <th class="py-3 px-4">Jenis</th>
                                    <th class="py-3 px-4">Realisasi / Anggaran</th>
                                    <th class="py-3 px-4">Penggunaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($budgetComparisonData as $item)
                                    <tr class="border-b dark:border-gray-700">
                                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                                            {{ $item['name'] }}
                                        </td>

                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                            Rp {{ number_format($item['expense'], 0, ',', '.') }}
                                            /
                                            <span class="text-xs text-gray-500">
                                                Rp {{ number_format($item['budget'], 0, ',', '.') }}
                                            </span>
                                        </td>

                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                @php
                                                    $width = min($item['percentage'], 100);
                                                    $color =
                                                        $item['percentage'] > 100
                                                            ? 'bg-red-500'
                                                            : ($item['percentage'] > 80
                                                                ? 'bg-yellow-400'
                                                                : 'bg-emerald-500');
                                                @endphp

                                                <div class="flex-1 bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                                                    <div class="{{ $color }} h-2.5 rounded-full"
                                                         style="width: {{ $width }}%">
                                                    </div>
                                                </div>

                                                <span class="w-[48px] text-right font-semibold text-gray-800 dark:text-gray-200">
                                                    {{ $item['percentage'] }}%
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
        <section id="history-charts" class="mt-8 space-y-5 scroll-mt-24">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-teal-600 dark:text-teal-400">Analisis transaksi</p>
                    <h2 class="mt-1 text-xl font-semibold text-[var(--mw-ink)]">Riwayat per jenis</h2>
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">Periode kedua grafik: {{ $historyRangeLabel }}</p>
                </div>
            </div>

            <form id="history-filter-form" action="{{ route('dashboard') }}#history-charts" method="GET" class="space-y-5">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="uid" value="{{ $uid }}">
                <input type="hidden" name="y" value="{{ $ySel }}">
                <input type="hidden" name="m" value="{{ $mSel }}">

                <div class="{{ $cardStyle }}">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--mw-ink)]">Filter periode grafik</h3>
                            <p class="text-xs text-[var(--mw-muted)]">Berlaku untuk riwayat pengeluaran dan pemasukan di bawah.</p>
                        </div>
                        <button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">Terapkan filter</button>
                    </div>
                    @if ($historyError)
                        <p class="mb-4 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-200">{{ $historyError }}</p>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="history_period" class="{{ $labelStyle }}">Periode</label>
                            <select id="history_period" name="history_period" class="{{ $inputStyle }}">
                                <option value="month" @selected($historyPeriod === 'month')>Bulanan</option>
                                <option value="year" @selected($historyPeriod === 'year')>Tahunan</option>
                                <option value="custom" @selected($historyPeriod === 'custom')>Rentang tanggal</option>
                            </select>
                        </div>
                        <div data-history-year>
                            <label for="history_year" class="{{ $labelStyle }}">Tahun</label>
                            <input id="history_year" name="history_year" type="number" min="2000" max="2100" value="{{ $historyYear }}" class="{{ $inputStyle }}">
                        </div>
                        <div data-history-month>
                            <label for="history_month" class="{{ $labelStyle }}">Bulan</label>
                            <select id="history_month" name="history_month" class="{{ $inputStyle }}">
                                @for ($monthNumber = 1; $monthNumber <= 12; $monthNumber++)
                                    <option value="{{ $monthNumber }}" @selected($historyMonth === $monthNumber)>{{ \Carbon\Carbon::create(2000, $monthNumber, 1)->locale('id')->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                        <div data-history-custom>
                            <label for="history_from" class="{{ $labelStyle }}">Dari tanggal</label>
                            <input id="history_from" name="history_from" type="date" value="{{ $historyFrom }}" class="{{ $inputStyle }}">
                        </div>
                        <div data-history-custom>
                            <label for="history_to" class="{{ $labelStyle }}">Sampai tanggal</label>
                            <input id="history_to" name="history_to" type="date" value="{{ $historyTo }}" class="{{ $inputStyle }}">
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 xl:grid-cols-2">
                    @foreach ([['expense', 'Pengeluaran', $historyExpenseTypes, $selectedExpenseTypes, $expenseInterval, $historyExpenseTrend], ['income', 'Pemasukan', $historyIncomeTypes, $selectedIncomeTypes, $incomeInterval, $historyIncomeTrend]] as [$kind, $title, $types, $selectedTypes, $interval, $trend])
                        <div class="{{ $cardStyle }} min-w-0">
                            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-semibold text-[var(--mw-ink)]">Riwayat {{ strtolower($title) }}</h3>
                                    <p class="text-xs text-[var(--mw-muted)]">Nominal menurut jenis {{ strtolower($title) }}</p>
                                </div>
                                <div class="flex flex-wrap items-end gap-2">
                                    <div>
                                        <label for="{{ $kind }}_interval" class="{{ $labelStyle }}">Tampilan</label>
                                        <select id="{{ $kind }}_interval" name="{{ $kind }}_interval" class="{{ $inputStyle }}">
                                            <option value="day" @selected($interval === 'day')>Harian</option>
                                            <option value="month" @selected($interval === 'month')>Bulanan</option>
                                            <option value="year" @selected($interval === 'year')>Tahunan</option>
                                        </select>
                                    </div>
                                    <details data-type-picker class="relative">
                                        <summary class="cursor-pointer list-none rounded-lg border border-[var(--mw-line)] px-3 py-2 text-sm text-[var(--mw-ink)]">Jenis: <span data-picker-label>{{ count($selectedTypes) ? count($selectedTypes) . ' dipilih' : 'Semua' }}</span> ▾</summary>
                                        <div class="absolute right-0 z-20 mt-2 max-h-64 w-60 overflow-y-auto rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-3 shadow-xl">
                                            <div class="mb-2 flex items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-[var(--mw-muted)]">Pilih beberapa jenis</span>
                                                <button type="button" data-picker-clear class="text-xs font-semibold text-teal-600 hover:underline">Semua</button>
                                            </div>
                                            @forelse ($types as $type)
                                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-[var(--mw-ink)] hover:bg-teal-500/10">
                                                    <input type="checkbox" name="{{ $kind }}_types[]" value="{{ $type->id }}" @checked(in_array((int) $type->id, $selectedTypes, true)) class="rounded border-[var(--mw-line)] text-teal-600 focus:ring-teal-500">
                                                    <span>{{ $type->name }}</span>
                                                </label>
                                            @empty
                                                <p class="text-xs text-[var(--mw-muted)]">Belum ada jenis.</p>
                                            @endforelse
                                        </div>
                                    </details>
                                </div>
                            </div>
                            @if (count($trend['series']))
                                <div class="relative h-72"><canvas id="{{ $kind }}HistoryChart" aria-label="Grafik riwayat {{ strtolower($title) }}" role="img"></canvas></div>
                            @else
                                <div class="flex h-72 items-center justify-center rounded-xl border border-dashed border-[var(--mw-line)] text-center text-sm text-[var(--mw-muted)]">Belum ada transaksi untuk filter ini.</div>
                            @endif
                            <button type="submit" class="mt-4 text-sm font-semibold text-teal-600 hover:underline dark:text-teal-400">Terapkan pilihan grafik →</button>
                        </div>
                    @endforeach
                </div>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const rupiah = v => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(v ?? 0);
            const compact = v => new Intl.NumberFormat('id-ID', {
                notation: 'compact',
                maximumFractionDigits: 1
            }).format(v ?? 0);
            let isDark = document.documentElement.classList.contains('dark');
            (function() {
                const labels = @json($pieLabels ?? []);
                const values = @json($pieValues ?? []);
                if (!labels.length) return;
                const colors = ['#13b398', '#6384ed', '#ffad65', '#9f82ed', '#EF4444', '#EC4899', '#a5b4fc',
                    '#f9a8d4', '#34d399', '#fb923c', '#f87171', '#60a5fa'
                ];
                const ctx = document.getElementById('pieAccount')?.getContext('2d');
                const total = values.reduce((a, b) => a + b, 0);
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                            borderWidth: 3,
                            borderColor: isDark ? '#1f2937' : '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: (c) =>
                                        `${c.label}: ${rupiah(c.parsed)} (${((c.parsed/total)*100).toFixed(1)}%)`
                                }
                            }
                        }
                    }
                });
                const ul = document.getElementById('pieAccountLegend');
                if (!ul) return;
                ul.innerHTML = '';
                labels.forEach((name, i) => {
                    const pct = total ? ((values[i] / total) * 100).toFixed(1) : 0;
                    const li = document.createElement('li');
                    li.className = 'flex items-center justify-between text-sm';
                    li.innerHTML =
                        `<div class="flex items-center gap-2 overflow-hidden"><span class="w-3 h-3 rounded-full" style="background:${colors[i%colors.length]}"></span><span class="text-gray-700 dark:text-gray-300 truncate" data-label></span></div><div class="text-right ml-2"><span class="font-semibold text-gray-900 dark:text-white">${pct}%</span><span class="ml-2 text-xs text-gray-500 dark:text-gray-400">(${rupiah(values[i])})</span></div>`;
                    const label = li.querySelector('[data-label]');
                    label.title = label.textContent = name;
                    ul.append(li);
                });
            })();
            (function() {
                const labels = @json($monthLineLabels ?? []);
                const bud = @json($monthLineBudget ?? []);
                const income = @json($monthLineIncome ?? []);
                const expense = @json($monthLineExpense ?? []);
                const ctx = document.getElementById('lineBudget')?.getContext('2d');
                if (!ctx) return;
                const chartColors = {
                    budget: 'rgb(107,114,128)',
                    income: '#10b596',
                    expense: '#f68955',
                    text: isDark ? 'rgb(229,231,235)' : 'rgb(55,65,81)',
                    gridLines: isDark ? 'rgba(107,114,128,.2)' : 'rgba(209,213,219,.5)',
                };
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Anggaran',
                            data: bud,
                            borderDash: [6, 6],
                            borderWidth: 2,
                            pointRadius: 2,
                            fill: false,
                            tension: .25,
                            borderColor: chartColors.budget,
                            backgroundColor: chartColors.budget
                        }, {
                            label: 'Pemasukan',
                            data: income,
                            borderWidth: 2.5,
                            pointRadius: 2,
                            fill: false,
                            tension: .25,
                            borderColor: chartColors.income,
                            backgroundColor: chartColors.income
                        }, {
                            label: 'Pengeluaran',
                            data: expense,
                            borderWidth: 2.5,
                            pointRadius: 2,
                            fill: false,
                            tension: .25,
                            borderColor: chartColors.expense,
                            backgroundColor: chartColors.expense
                        }, ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        aspectRatio: 2,
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: {
                                    color: chartColors.text,
                                    usePointStyle: true,
                                    boxWidth: 8,
                                    font: {
                                        size: 10
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: (c) => `${c.dataset.label}: ${rupiah(c.parsed.y)}`
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: chartColors.text
                                },
                                grid: {
                                    color: chartColors.gridLines
                                }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: chartColors.text,
                                    callback: (v) => compact(v),
                                    count: 6
                                },
                                grid: {
                                    color: chartColors.gridLines
                                }
                            }
                        }
                    }
                });
            })();
            (function() {
                const rows = @json($pieExpenseRows ?? []);
                if (!rows.length) return;
                const labels = rows.map(r => r.name);
                const values = rows.map(r => parseFloat(r.total));
                const ctx = document.getElementById('pieExpense')?.getContext('2d');
                if (!ctx) return;
                const colors = ['#ef4444', '#f97316', '#f59e0b', '#eab308', '#84cc16', '#22c55e', '#10b981',
                    '#06b6d4', '#3b82f6', '#8b5cf6', '#ec4899'
                ];
                const total = values.reduce((a, b) => a + b, 0);
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                            borderWidth: 3,
                            borderColor: isDark ? '#1f2937' : '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: (c) =>
                                        `${c.label}: ${rupiah(c.parsed)} (${((c.parsed/total)*100).toFixed(1)}%)`
                                }
                            }
                        }
                    }
                });
                const ul = document.getElementById('pieExpenseLegend');
                if (!ul) return;
                ul.innerHTML = '';
                rows.forEach((row, i) => {
                    const pct = total ? ((parseFloat(row.total) / total) * 100).toFixed(1) : 0;
                    const li = document.createElement('li');
                    li.className = 'flex items-center justify-between text-sm';
                    li.innerHTML =
                        `<div class="flex items-center gap-2 overflow-hidden"><span class="w-3 h-3 rounded-full" style="background:${colors[i%colors.length]}"></span><span class="text-gray-700 dark:text-gray-300 truncate" data-label></span></div><div class="text-right ml-2 shrink-0"><span class="text-xs text-gray-500 dark:text-gray-400">${rupiah(parseFloat(row.total))}</span><span class="ml-2 font-semibold text-gray-900 dark:text-white w-[50px] inline-block text-right">${pct}%</span></div>`;
                    const label = li.querySelector('[data-label]');
                    label.title = label.textContent = row.name;
                    ul.append(li);
                });
            })();
            (function() {
                const rows = @json($pieIncomeRows ?? []);
                if (!rows.length) return;
                const labels = rows.map(r => r.name);
                const values = rows.map(r => parseFloat(r.total));
                const ctx = document.getElementById('pieIncome')?.getContext('2d');
                if (!ctx) return;
                const colors = ['#10b981', '#34d399', '#22d3ee', '#60a5fa', '#6366f1', '#a78bfa', '#f472b6',
                    '#fb7185', '#f59e0b'
                ];
                const total = values.reduce((a, b) => a + b, 0);
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                            borderWidth: 3,
                            borderColor: isDark ? '#1f2937' : '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: (c) =>
                                        `${c.label}: ${rupiah(c.parsed)} (${((c.parsed/total)*100).toFixed(1)}%)`
                                }
                            }
                        }
                    }
                });
                const ul = document.getElementById('pieIncomeLegend');
                if (!ul) return;
                ul.innerHTML = '';
                rows.forEach((row, i) => {
                    const pct = total ? ((parseFloat(row.total) / total) * 100).toFixed(1) : 0;
                    const li = document.createElement('li');
                    li.className = 'flex items-center justify-between text-sm';
                    li.innerHTML =
                        `<div class="flex items-center gap-2 overflow-hidden"><span class="w-3 h-3 rounded-full" style="background:${colors[i%colors.length]}"></span><span class="text-gray-700 dark:text-gray-300 truncate" data-label></span></div><div class="text-right ml-2 shrink-0"><span class="text-xs text-gray-500 dark:text-gray-400">${rupiah(parseFloat(row.total))}</span><span class="ml-2 font-semibold text-gray-900 dark:text-white w-[50px] inline-block text-right">${pct}%</span></div>`;
                    const label = li.querySelector('[data-label]');
                    label.title = label.textContent = row.name;
                    ul.append(li);
                });
            })();
            @if ($mode === 'month')
                (function() {
                    const gridContainer = document.getElementById('heatmapGrid');
                    if (!gridContainer) return;
                    const data = @json($heatmap ?? []);
                    const meta = @json($heatmapMeta ?? []);
                    const maxVal = Math.max(1, ...data.map(d => d.value));
                    const base = [239, 68, 68];
                    const baseEmptyBg = isDark ? 'rgba(55,65,81,.4)' : 'rgba(243,244,246,1)';
                    const borderColor = isDark ? 'rgba(75,85,99,.3)' : 'rgba(229,231,235,.8)';
                    gridContainer.innerHTML =
                        `<style>.hm-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}.hm-header{text-align:center;font-size:.75rem;font-weight:600;color:${isDark?'#9ca3af':'#6b7280'};padding-bottom:6px;text-transform:uppercase}.hm-cell{aspect-ratio:1/1;border-radius:6px;padding:6px;line-height:1;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between}.hm-cell-empty{background-color:transparent;border:none}.hm-day-number{font-weight:600;font-size:.75rem}.hm-value{font-weight:700;font-size:.8rem;text-align:right}</style><div class="hm-grid">${['Min','Sen','Sel','Rab','Kam','Jum','Sab'].map(d=>`<div class="hm-header">${d}</div>`).join('')}</div><div class="hm-grid mt-2"></div>`;
                    const grid = gridContainer.querySelector('.hm-grid.mt-2');
                    for (let i = 0; i < meta.firstWeekday; i++) grid.insertAdjacentHTML('beforeend',
                        '<div class="hm-cell hm-cell-empty"></div>');
                    data.forEach(item => {
                        const v = item.value || 0;
                        const a = v > 0 ? 0.15 + (v / maxVal) * 0.85 : 0;
                        const cell = document.createElement('div');
                        cell.className = 'hm-cell';
                        cell.dataset.value = String(v);
                        cell.title = `Tgl ${item.day}: ${rupiah(v)}`;
                        cell.style.backgroundColor = v > 0 ?
                            `rgba(${base[0]},${base[1]},${base[2]},${a})` : baseEmptyBg;
                        cell.style.color = v > 0 ? '#fff' : (isDark ? '#d1d5db' : '#374151');
                        cell.innerHTML =
                            `<span class="hm-day-number">${item.day}</span>${v>0?`<span class="hm-value">${compact(v)}</span>`:''}`;
                        grid.appendChild(cell);
                    });
                })();
            @endif

            // ------- Chart: Perbandingan Anggaran (Horizontal Bar) -------
            (function() {
                const data = @json($budgetComparisonData ?? []);
                if (!data.length) return;
                const reversedData = [...data].reverse();
                const labels = reversedData.map(d => d.name);
                const budgetData = reversedData.map(d => d.budget);
                const expenseData = reversedData.map(d => d.expense);
                const container = document.getElementById('budgetComparisonChartContainer');
                const barHeight = 40;
                container.style.height = `${labels.length * barHeight}px`;
                const ctx = document.getElementById('budgetComparisonChart')?.getContext('2d');
                if (!ctx) return;
                const chartColors = {
                    budget: isDark ? 'rgba(107, 114, 128, 0.6)' : 'rgba(156, 163, 175, 0.6)',
                    expense: isDark ? 'rgba(239, 68, 68, 0.7)' : 'rgba(239, 68, 68, 0.8)',
                    text: isDark ? 'rgb(229,231,235)' : 'rgb(55,65,81)',
                    gridLines: isDark ? 'rgba(107,114,128,.2)' : 'rgba(209,213,219,.5)',
                };
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                                label: 'Anggaran',
                                data: budgetData,
                                backgroundColor: chartColors.budget,
                                borderWidth: 1,
                                borderColor: isDark ? '#4b5563' : '#e5e7eb',
                            },
                            {
                                label: 'Realisasi',
                                data: expenseData,
                                backgroundColor: chartColors.expense,
                            }
                        ]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: {
                                    color: chartColors.text,
                                    usePointStyle: true,
                                    boxWidth: 8
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: (c) => `${c.dataset.label}: ${rupiah(c.raw)}`
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    color: chartColors.text,
                                    callback: (v) => compact(v)
                                },
                                grid: {
                                    color: chartColors.gridLines
                                }
                            },
                            y: {
                                ticks: {
                                    color: chartColors.text
                                },
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            })();

            // Dua grafik riwayat memakai rentang bersama dan agregasi masing-masing.
            const historyPeriod = document.getElementById('history_period');
            const updateHistoryFields = () => {
                const period = historyPeriod?.value;
                document.querySelectorAll('[data-history-year]').forEach(el => el.classList.toggle('hidden', period === 'custom'));
                document.querySelectorAll('[data-history-month]').forEach(el => el.classList.toggle('hidden', period !== 'month'));
                document.querySelectorAll('[data-history-custom]').forEach(el => el.classList.toggle('hidden', period !== 'custom'));
            };
            historyPeriod?.addEventListener('change', updateHistoryFields);
            updateHistoryFields();

            document.querySelectorAll('[data-type-picker]').forEach(picker => {
                const boxes = [...picker.querySelectorAll('input[type="checkbox"]')];
                const label = picker.querySelector('[data-picker-label]');
                const updateLabel = () => {
                    const count = boxes.filter(box => box.checked).length;
                    label.textContent = count ? `${count} dipilih` : 'Semua';
                };
                boxes.forEach(box => box.addEventListener('change', updateLabel));
                picker.querySelector('[data-picker-clear]')?.addEventListener('click', () => {
                    boxes.forEach(box => { box.checked = false; });
                    updateLabel();
                });
            });

            const historyColors = ['#0d9488', '#6366f1', '#f59e0b', '#ec4899', '#2563eb', '#84cc16', '#8b5cf6', '#ef4444'];
            const drawHistory = (canvasId, trend) => {
                const ctx = document.getElementById(canvasId)?.getContext('2d');
                if (!ctx || !trend.series.length) return;
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: trend.labels,
                        datasets: trend.series.map((series, index) => ({
                            label: series.name,
                            data: series.values,
                            borderColor: historyColors[index % historyColors.length],
                            backgroundColor: historyColors[index % historyColors.length],
                            borderWidth: 2.5,
                            tension: 0.25,
                            pointRadius: trend.labels.length > 50 ? 0 : 2,
                            pointHoverRadius: 5,
                            fill: false
                        }))
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'bottom', labels: { color: isDark ? '#e5e7eb' : '#374151', usePointStyle: true, boxWidth: 8 } },
                            tooltip: { callbacks: { label: item => `${item.dataset.label}: ${rupiah(item.parsed.y)}` } }
                        },
                        scales: {
                            x: { ticks: { color: isDark ? '#e5e7eb' : '#374151', maxTicksLimit: 12 }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: isDark ? '#e5e7eb' : '#374151', callback: value => compact(value) }, grid: { color: isDark ? 'rgba(107,114,128,.2)' : 'rgba(209,213,219,.5)' } }
                        }
                    }
                });
            };
            drawHistory('expenseHistoryChart', @json($historyExpenseTrend));
            drawHistory('incomeHistoryChart', @json($historyIncomeTrend));

            window.addEventListener('mywealthy:theme-changed', event => {
                isDark = event.detail.dark;
                const textColor = isDark ? 'rgb(229,231,235)' : 'rgb(55,65,81)';
                const gridColor = isDark ? 'rgba(107,114,128,.2)' : 'rgba(209,213,219,.5)';

                document.querySelectorAll('canvas').forEach(canvas => {
                    const chart = Chart.getChart(canvas);
                    if (!chart) return;

                    if (chart.config.type === 'doughnut') {
                        chart.data.datasets.forEach(dataset => {
                            dataset.borderColor = isDark ? '#1f2937' : '#fff';
                        });
                    }

                    const legendLabels = chart.options.plugins?.legend?.labels;
                    if (legendLabels) legendLabels.color = textColor;

                    Object.values(chart.options.scales || {}).forEach(scale => {
                        if (scale.ticks) scale.ticks.color = textColor;
                        if (scale.grid && scale.grid.display !== false) scale.grid.color = gridColor;
                    });

                    chart.update('none');
                });

                document.querySelectorAll('#heatmapGrid .hm-header').forEach(header => {
                    header.style.color = isDark ? '#9ca3af' : '#6b7280';
                });
                document.querySelectorAll('#heatmapGrid .hm-cell').forEach(cell => {
                    if (Number(cell.dataset.value) === 0) {
                        cell.style.backgroundColor = isDark ? 'rgba(55,65,81,.4)' : 'rgba(243,244,246,1)';
                        cell.style.color = isDark ? '#d1d5db' : '#374151';
                    }
                });
            });
        });
    </script>
@endpush
