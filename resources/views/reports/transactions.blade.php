<x-app-layout>
    @php
        $expense = $kind === 'expense';
        $title = $expense ? 'Laporan pengeluaran' : 'Laporan pemasukan';
        $route = $expense ? 'reports.expenses' : 'reports.incomes';
        $access = request()->attributes->get('menuAccess');
        $total = (float) $summary->total;
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Laporan transaksi</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">{{ $title }}</h1>
                <p class="mt-2 text-sm text-[var(--mw-muted)]">Transaksi aktif dari {{ \Carbon\Carbon::parse($start)->translatedFormat('d M Y') }} sampai {{ \Carbon\Carbon::parse($end)->translatedFormat('d M Y') }}. Ringkasan mengikuti semua filter di bawah.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($access?->allows('reports.expenses'))
                    <a href="{{ route('reports.expenses') }}" class="rounded-xl px-4 py-2.5 text-sm font-bold {{ $expense ? 'bg-teal-600 text-white' : 'border border-[var(--mw-line)] bg-[var(--mw-paper)] text-[var(--mw-ink)] hover:border-teal-400' }}">Pengeluaran</a>
                @endif
                @if ($access?->allows('reports.incomes'))
                    <a href="{{ route('reports.incomes') }}" class="rounded-xl px-4 py-2.5 text-sm font-bold {{ ! $expense ? 'bg-teal-600 text-white' : 'border border-[var(--mw-line)] bg-[var(--mw-paper)] text-[var(--mw-ink)] hover:border-teal-400' }}">Pemasukan</a>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">{{ $errors->first() }}</div>
        @endif

        <div class="mt-7 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border {{ $expense ? 'border-rose-700 bg-gradient-to-br from-rose-700 to-rose-600' : 'border-teal-700 bg-gradient-to-br from-teal-700 to-teal-600' }} p-5 text-white shadow-sm">
                <p class="text-sm font-medium text-white/80">Total {{ $expense ? 'pengeluaran' : 'pemasukan' }}</p>
                <strong class="mt-3 block text-2xl font-extrabold tabular-nums">Rp {{ number_format($total, 2, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-white/80">Sesuai periode dan filter terpilih</p>
            </div>
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm">
                <p class="text-sm font-medium text-[var(--mw-muted)]">Jumlah transaksi</p>
                <strong class="mt-3 block text-2xl font-extrabold tabular-nums text-[var(--mw-ink)]">{{ number_format((int) $summary->transaction_count, 0, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-[var(--mw-muted)]">Transaksi yang belum dihapus</p>
            </div>
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm">
                <p class="text-sm font-medium text-[var(--mw-muted)]">Rata-rata per transaksi</p>
                <strong class="mt-3 block text-2xl font-extrabold tabular-nums text-[var(--mw-ink)]">Rp {{ number_format((float) $summary->average, 2, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-[var(--mw-muted)]">Total dibagi jumlah transaksi</p>
            </div>
        </div>

        <section class="mt-6 overflow-hidden rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] shadow-sm">
            <div class="border-b border-[var(--mw-line)] px-5 py-5 sm:px-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Jenis terbesar</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">Maksimal 10 jenis berdasarkan nominal dalam hasil filter.</p>
            </div>
            <div class="divide-y divide-[var(--mw-line)]">
                @forelse ($top10 as $item)
                    @php $share = $total > 0 ? min(100, (float) $item->total / $total * 100) : 0; @endphp
                    <div class="grid gap-3 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span class="font-bold text-[var(--mw-ink)]">{{ $item->label }}</span>
                                <span class="text-xs text-[var(--mw-muted)]">{{ number_format((int) $item->transaction_count, 0, ',', '.') }} transaksi · {{ number_format($share, 1, ',', '.') }}%</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-teal-50 dark:bg-teal-900/25"><div class="h-full rounded-full {{ $expense ? 'bg-rose-500' : 'bg-teal-500' }}" style="width: {{ $share }}%"></div></div>
                        </div>
                        <strong class="text-right text-sm tabular-nums text-[var(--mw-ink)]">Rp {{ number_format((float) $item->total, 2, ',', '.') }}</strong>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-[var(--mw-muted)]">Belum ada transaksi untuk filter ini.</p>
                @endforelse
            </div>
        </section>

        <div class="mt-6">
            <x-data-grid id="report-transactions" :rows="$history" :action="route($route)" :reset-url="route($route)"
                title="Rincian transaksi" :description="$canViewAll ? 'Cari transaksi, pilih pemilik dan akun, lalu telusuri halaman riwayat.' : 'Cari transaksi dan akun, lalu telusuri halaman riwayat.'"
                search-placeholder="Cari catatan, jenis, bank, atau pemilik...">
                <x-slot:filters>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Dari tanggal
                        <input type="date" name="start_date" value="{{ $start }}" class="mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                    </label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Sampai tanggal
                        <input type="date" name="end_date" value="{{ $end }}" class="mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                    </label>
                    @if ($canViewAll)
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Pemilik
                        <select name="owner" class="mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500" onchange="this.form.elements.account.value = ''">
                            <option value="">Semua pemilik</option>
                            @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected((string) $ownerId === (string) $owner->id)>{{ $owner->name }}</option>@endforeach
                        </select>
                    </label>
                    @else
                    <div class="text-xs font-semibold text-[var(--mw-muted)]">Pemilik<span class="mt-1.5 block py-2.5 text-sm text-[var(--mw-ink)]">Data saya</span></div>
                    @endif
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun bank
                        <select name="account" class="mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua akun</option>
                            @foreach ($accounts as $account)<option value="{{ $account->id }}" @selected((string) $accountId === (string) $account->id)>{{ $account->name }} · {{ $account->owner_name ?? 'Tanpa pemilik' }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Jenis {{ $expense ? 'pengeluaran' : 'pemasukan' }}
                        <select name="{{ $typeParameter }}" class="mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua jenis</option>
                            @foreach ($types as $type)<option value="{{ $type->id }}" @selected((string) $typeId === (string) $type->id)>{{ $type->name }}</option>@endforeach
                        </select>
                    </label>
                </x-slot:filters>
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Jenis dan catatan</th>
                        <th class="px-5 py-3">Akun bank</th><th class="px-5 py-3">Pemilik</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @forelse ($history as $item)
                        <tr class="hover:bg-teal-50/40 dark:hover:bg-teal-900/10">
                            <td class="whitespace-nowrap px-5 py-4 text-[var(--mw-muted)]">{{ \Carbon\Carbon::parse($item->transaction_date)->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-4"><span class="font-semibold">{{ $item->type_name ?? 'Tanpa jenis' }}</span><span class="mt-1 block max-w-xs truncate text-xs text-[var(--mw-muted)]" title="{{ $item->description }}">{{ $item->description ?: 'Tanpa catatan' }}</span></td>
                            <td class="px-5 py-4"><span class="font-medium">{{ $item->account_name ?? 'Akun #'.$item->opening_balance_id }}</span><span class="mt-1 block text-xs text-[var(--mw-muted)]">{{ $item->bank_name ?? 'Bank tidak tersedia' }}{{ $item->account_number ? ' · '.$item->account_number : '' }}</span></td>
                            <td class="px-5 py-4 text-[var(--mw-muted)]">{{ $item->owner_name ?? 'Pengguna tidak tersedia' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums {{ $expense ? 'text-rose-600 dark:text-rose-300' : 'text-teal-700 dark:text-teal-300' }}">Rp {{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-[var(--mw-muted)]">Tidak ada transaksi yang cocok.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>
    </div>
</x-app-layout>
