@php
    $isPayable = $kind === 'payable';
    $routeName = $isPayable ? 'payment' : 'cash-receipts';
    $label = $isPayable ? 'Pembayaran Utang' : 'Penerimaan Piutang';
    $code = $isPayable ? 'HK' : 'PM';
    $debtFilter = $isPayable ? 'payable' : 'receivable';
    $access = request()->attributes->get('menuAccess');
    $canCreate = $access?->allows($routeName.'.store') ?? false;
    $canEdit = $access?->allows($routeName.'.update') ?? false;
    $canDelete = $access?->allows($routeName.'.destroy') ?? false;
    $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
    $columns = [
        ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
        ['key' => 'account', 'label' => 'Akun bank', 'type' => 'text'],
        ['key' => 'amount', 'label' => 'Nominal', 'type' => 'number'],
        ['key' => 'reference', 'label' => 'Referensi', 'type' => 'text'],
        ['key' => 'note', 'label' => 'Keterangan', 'type' => 'text'],
    ];
@endphp
<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div><p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi bank · {{ $code }}</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">{{ $label }}</h1><p class="mt-2 text-sm text-[var(--mw-muted)]">{{ $isPayable ? 'Setiap pembayaran mengurangi utang dan saldo akun bank.' : 'Setiap penerimaan mengurangi piutang dan menambah saldo akun bank.' }}</p></div>
            @if ($canCreate)<a href="{{ route($routeName.'.create') }}" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">+ Catat {{ $isPayable ? 'pembayaran' : 'penerimaan' }}</a>@endif
        </div>
        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        <div class="mt-7">
            <x-data-grid id="settlement-grid" :rows="$rows" :action="route($routeName.'.index')" :grid-columns="$columns" :title="'Riwayat '.$label" description="Jurnal bank dan sisa utang/piutang diperbarui saat transaksi dibuat, diubah, atau dihapus." search-placeholder="Cari referensi, keterangan, atau akun bank...">
                <x-slot:filters>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">{{ $isPayable ? 'Utang' : 'Piutang' }}<select name="{{ $debtFilter }}" class="{{ $fieldClass }}"><option value="">Semua</option>@foreach ($debts as $debt)<option value="{{ $debt->id }}" @selected(request($debtFilter) == $debt->id)>#{{ $debt->id }} · {{ $debt->party?->name ?? 'Tanpa nama' }}</option>@endforeach</select></label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun bank<select name="account" class="{{ $fieldClass }}"><option value="">Semua</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account') == $account->id)>{{ $account->name }}</option>@endforeach</select></label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutan<select name="sort" class="{{ $fieldClass }}"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option><option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option></select></label>
                </x-slot:filters>
                <x-slot:head><tr><x-data-grid.heading label="Tanggal" field="date" /><x-data-grid.heading label="{{ $isPayable ? 'Kreditur' : 'Debitur' }}" /><x-data-grid.heading label="Akun bank" field="account" /><x-data-grid.heading label="Kode" /><x-data-grid.heading label="Nominal" field="amount" align="right" /><x-data-grid.heading label="Referensi / keterangan" field="reference" /><x-data-grid.heading label="Aksi" /></tr></x-slot:head>
                <x-slot:body>
                    @forelse ($rows as $row)
                        @php $debt = $isPayable ? $row->payable : $row->receivable; @endphp
                        <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                            <td class="whitespace-nowrap px-4 py-4">{{ $row->paid_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-4"><span class="font-semibold">{{ $debt?->party?->name ?? 'Data tidak tersedia' }}</span><span class="block text-xs text-[var(--mw-muted)]">#{{ $debt?->id ?? ($isPayable ? $row->payable_id : $row->receivable_id) }}</span></td>
                            <td class="px-4 py-4"><span class="font-semibold">{{ $row->openingBalance?->name ?? 'Akun tidak tersedia' }}</span><span class="block text-xs text-[var(--mw-muted)]">{{ $row->openingBalance?->bank?->bank_id ?: 'Tanpa nomor rekening' }}</span></td>
                            <td class="px-4 py-4"><span class="rounded-lg bg-teal-50 px-2 py-1 text-xs font-bold text-teal-700 dark:bg-teal-900/30 dark:text-teal-200">{{ $code }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-right font-bold {{ $isPayable ? 'text-rose-700 dark:text-rose-300' : 'text-teal-700 dark:text-teal-300' }}">{{ $isPayable ? '−' : '+' }} Rp {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                            <td class="max-w-[240px] px-4 py-4"><span class="font-medium">{{ $row->reference ?: '—' }}</span><span class="block truncate text-xs text-[var(--mw-muted)]" title="{{ $row->note }}">{{ $row->note ?: 'Tanpa keterangan' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4"><div class="flex items-center gap-3">@if ($canEdit)<a href="{{ route($routeName.'.edit', $row) }}" class="font-semibold text-teal-700 hover:underline dark:text-teal-300">Ubah</a>@endif @if ($canDelete)<form method="POST" action="{{ route($routeName.'.destroy', $row) }}" onsubmit="return confirm('Hapus transaksi ini? Saldo dan sisa tagihan akan dihitung ulang.')">@csrf @method('DELETE')<button type="submit" class="font-semibold text-rose-700 hover:underline dark:text-rose-300">Hapus</button></form>@endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada transaksi yang cocok dengan filter.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>
    </div>
</x-app-layout>
