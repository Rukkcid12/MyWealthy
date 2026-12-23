@php
    $isPayable = $kind === 'payable';
    $routeName = $isPayable ? 'hp.payables' : 'hp.receivables';
    $paymentRoute = $isPayable ? 'payment' : 'cash-receipts';
    $partyField = $isPayable ? 'creditor_party_id' : 'debtor_party_id';
    $partyLabel = $isPayable ? 'Kreditur' : 'Debitur';
    $title = $isPayable ? 'Utang' : 'Piutang';
    $code = $isPayable ? 'HM' : 'PG';
    $access = request()->attributes->get('menuAccess');
    $canCreate = $access?->allows($routeName.'.store') ?? false;
    $canEdit = $access?->allows($routeName.'.update') ?? false;
    $canDelete = $access?->allows($routeName.'.destroy') ?? false;
    $canSettle = $access?->allows($paymentRoute.'.create') ?? false;
    $canViewBank = $access?->allows('cashbank.index') ?? false;
    $canViewOpening = $access?->allows('saldo.awal.index') ?? false;
    $canViewParty = $access?->allows($isPayable ? 'creditur.index' : 'debitur.index') ?? false;
    $tab = $editing || ($canCreate && request('tab') !== 'history') ? 'entry' : 'history';
    $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
    $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
    $columns = [
        ['key' => 'date', 'label' => 'Tanggal transaksi', 'type' => 'date'],
        ['key' => 'party', 'label' => $partyLabel, 'type' => 'text'],
        ['key' => 'account', 'label' => 'Akun bank', 'type' => 'text'],
        ['key' => 'amount', 'label' => 'Pokok', 'type' => 'number'],
        ['key' => 'due', 'label' => 'Jatuh tempo', 'type' => 'date'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
        ['key' => 'comment', 'label' => 'Keterangan', 'type' => 'text'],
    ];
@endphp
<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi bank · {{ $code }}</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">{{ $title }}</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">{{ $isPayable ? 'Catat dana pinjaman yang masuk ke akun bank. Pembayaran berikutnya dicatat sebagai HK.' : 'Catat dana yang dipinjamkan dari akun bank. Penerimaan berikutnya dicatat sebagai PM.' }}</p>

        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200"><strong>Periksa kembali data berikut:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <nav class="mt-8 flex flex-wrap gap-1 border-b border-[var(--mw-line)]" aria-label="Bagian {{ strtolower($title) }}">
            @if ($canCreate || $editing)<a href="{{ $editing ? route($routeName.'.index', ['tab' => 'entry', 'edit' => $editing->id]) : route($routeName.'.index') }}" @if ($tab === 'entry') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'entry' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">{{ $editing ? 'Ubah '.$title : 'Catat '.$title }}</a>@endif
            <a href="{{ route($routeName.'.index', ['tab' => 'history']) }}" @if ($tab === 'history') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'history' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Riwayat {{ $title }}</a>
            @if ($canSettle)<a href="{{ route($paymentRoute.'.index') }}" class="border-b-2 border-transparent px-4 py-3 text-sm font-bold text-[var(--mw-muted)] hover:text-teal-700">{{ $isPayable ? 'Pembayaran HK' : 'Penerimaan PM' }}</a>@endif
        </nav>

        @if ($tab === 'entry')
            <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">{{ $editing ? 'Ubah transaksi '.$title : 'Catat transaksi '.$title }}</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">{{ $isPayable ? 'Pilih akun penerima dana dan kreditur. Jurnal HM menambah saldo akun.' : 'Pilih akun sumber dana dan debitur. Jurnal PG mengurangi saldo akun.' }}</p>
                @if ($accounts->isEmpty() || $parties->isEmpty())
                    <div class="mt-5 rounded-xl border border-[var(--mw-line)] bg-teal-50/60 px-4 py-4 text-sm text-[var(--mw-muted)] dark:bg-teal-900/15">
                        Lengkapi
                        @if ($accounts->isEmpty())
                            akun bank @if ($canViewBank)<a href="{{ route('cashbank.index') }}" class="font-bold text-teal-700 hover:underline dark:text-teal-300">di Master Bank</a>@endif
                            beserta
                            @if ($canViewOpening)
                                <a href="{{ route('saldo.awal.index') }}" class="font-bold text-teal-700 hover:underline dark:text-teal-300">Saldo Awal</a>
                            @else
                                saldo awal
                            @endif
                        @endif
                        @if ($accounts->isEmpty() && $parties->isEmpty()) dan @endif
                        @if ($parties->isEmpty())
                            data {{ strtolower($partyLabel) }} @if ($canViewParty)<a href="{{ route($isPayable ? 'creditur.index' : 'debitur.index') }}" class="font-bold text-teal-700 hover:underline dark:text-teal-300">di Master Data</a>@endif
                        @endif
                        sebelum mencatat transaksi.
                    </div>
                @else
                    <form method="POST" action="{{ $editing ? route($routeName.'.update', $editing) : route($routeName.'.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf @if ($editing) @method('PUT') @endif
                        <div><label for="opening_balance_id" class="{{ $labelClass }}">{{ $isPayable ? 'Akun bank penerima dana' : 'Akun bank sumber dana' }} *</label><select id="opening_balance_id" name="opening_balance_id" required class="{{ $fieldClass }}"><option value="">Pilih akun bank</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(old('opening_balance_id', $editing?->opening_balance_id) == $account->id)>{{ $account->bank?->bank_name ?? $account->name }} · {{ $account->bank?->bank_id ?: 'Tanpa nomor rekening' }} · {{ $account->name }}</option>@endforeach</select></div>
                        <div><label for="party_id" class="{{ $labelClass }}">{{ $partyLabel }} *</label><select id="party_id" name="{{ $partyField }}" required class="{{ $fieldClass }}"><option value="">Pilih {{ strtolower($partyLabel) }}</option>@foreach ($parties as $party)<option value="{{ $party->id }}" @selected(old($partyField, $editing?->{$partyField}) == $party->id)>{{ $party->name }}</option>@endforeach</select></div>
                        <div><label for="transaction_date" class="{{ $labelClass }}">Tanggal transaksi *</label><input id="transaction_date" name="transaction_date" type="date" required value="{{ old('transaction_date', $editing?->transaction_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="{{ $fieldClass }}"></div>
                        <div><label for="formatted_amount" class="{{ $labelClass }}">Pokok {{ strtolower($title) }} (Rp) *</label><input id="formatted_amount" name="formatted_amount" type="number" inputmode="decimal" min="0.01" max="9999999999999.99" step="0.01" required value="{{ old('formatted_amount', $editing?->loan_amount) }}" class="{{ $fieldClass }}"></div>
                        <div><label for="due_date" class="{{ $labelClass }}">Tanggal jatuh tempo *</label><input id="due_date" name="due_date" type="date" required value="{{ old('due_date', $editing?->due_date?->format('Y-m-d')) }}" class="{{ $fieldClass }}"></div>
                        <div><label for="comment" class="{{ $labelClass }}">Keterangan</label><input id="comment" name="comment" type="text" maxlength="255" value="{{ old('comment', $editing?->comment) }}" class="{{ $fieldClass }}"></div>
                        <div class="flex flex-wrap justify-end gap-3 border-t border-[var(--mw-line)] pt-4 sm:col-span-2">@if ($editing)<a href="{{ route($routeName.'.index', ['tab' => 'history']) }}" class="rounded-xl border border-[var(--mw-line)] px-5 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</a>@endif<button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">{{ $editing ? 'Simpan perubahan' : 'Catat transaksi '.$code }}</button></div>
                    </form>
                @endif
            </section>
        @else
            <div class="mt-6">
                <x-data-grid id="debt-grid" :rows="$items" :action="route($routeName.'.index')" :grid-columns="$columns" :title="'Riwayat '.$title" description="Pokok, pembayaran aktif, dan sisa tagihan ditampilkan bersama jurnal HM/PG." search-placeholder="Cari nama pihak, akun bank, atau keterangan...">
                    <x-slot:hidden><input type="hidden" name="tab" value="history"></x-slot:hidden>
                    <x-slot:filters>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">{{ $partyLabel }}<select name="party" class="{{ $fieldClass }}"><option value="">Semua</option>@foreach ($parties as $party)<option value="{{ $party->id }}" @selected(request('party') == $party->id)>{{ $party->name }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun bank<select name="account" class="{{ $fieldClass }}"><option value="">Semua</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account') == $account->id)>{{ $account->name }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Status<select name="status" class="{{ $fieldClass }}"><option value="">Semua</option><option value="pending" @selected(request('status') === 'pending')>Belum dibayar</option><option value="partial" @selected(request('status') === 'partial')>Sebagian</option><option value="paid" @selected(request('status') === 'paid')>Lunas</option></select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan<select name="sort" class="{{ $fieldClass }}"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option><option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option><option value="due" @selected(request('sort') === 'due')>Jatuh tempo</option></select></label>
                    </x-slot:filters>
                    <x-slot:head><tr><x-data-grid.heading label="Tanggal" field="date" /><x-data-grid.heading :label="$partyLabel" field="party" /><x-data-grid.heading label="Akun bank" field="account" /><x-data-grid.heading label="Kode" /><x-data-grid.heading label="Pokok" field="amount" align="right" /><x-data-grid.heading label="Terbayar" align="right" /><x-data-grid.heading label="Sisa" align="right" /><x-data-grid.heading label="Jatuh tempo" field="due" /><x-data-grid.heading label="Status" field="status" /><x-data-grid.heading label="Aksi" /></tr></x-slot:head>
                    <x-slot:body>
                        @forelse ($items as $item)
                            @php
                                $paid = (float) ($item->settled_amount ?? 0);
                                $remaining = max(0, round((float) $item->loan_amount - $paid, 2));
                                $status = $remaining <= 0 ? 'Lunas' : ($paid > 0 ? 'Sebagian' : 'Belum dibayar');
                            @endphp
                            <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                                <td class="whitespace-nowrap px-4 py-4">{{ $item->transaction_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-4"><span class="font-semibold">{{ $item->party?->name ?? 'Pihak tidak tersedia' }}</span><span class="block max-w-[200px] truncate text-xs text-[var(--mw-muted)]" title="{{ $item->comment }}">{{ $item->comment ?: '#'.$item->id }}</span></td>
                                <td class="px-4 py-4"><span class="font-semibold">{{ $item->openingBalance?->name ?? 'Akun tidak tersedia' }}</span><span class="block text-xs text-[var(--mw-muted)]">{{ $item->openingBalance?->bank?->bank_id ?: 'Tanpa nomor rekening' }}</span></td>
                                <td class="px-4 py-4"><span class="rounded-lg px-2 py-1 text-xs font-bold {{ $isPayable ? 'bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-200' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' }}">{{ $code }}</span></td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-semibold">Rp {{ number_format((float) $item->loan_amount, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-[var(--mw-muted)]">Rp {{ number_format($paid, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-bold {{ $remaining > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-teal-700 dark:text-teal-300' }}">Rp {{ number_format($remaining, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $item->due_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-4"><span class="rounded-lg px-2 py-1 text-xs font-bold {{ $remaining <= 0 ? 'bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-200' : ($paid > 0 ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-200') }}">{{ $status }}</span></td>
                                <td class="whitespace-nowrap px-4 py-4"><div class="flex items-center gap-3">@if ($canSettle && $remaining > 0)<a href="{{ route($paymentRoute.'.create', [$isPayable ? 'payable_id' : 'receivable_id' => $item->id]) }}" class="font-semibold text-teal-700 hover:underline dark:text-teal-300">{{ $isPayable ? 'Bayar' : 'Terima' }}</a>@endif @if ($canEdit)<a href="{{ route($routeName.'.index', ['tab' => 'entry', 'edit' => $item->id]) }}" class="font-semibold text-teal-700 hover:underline dark:text-teal-300">Ubah</a>@endif @if ($canDelete && $paid <= 0)<form method="POST" action="{{ route($routeName.'.destroy', $item) }}" onsubmit="return confirm('Hapus {{ strtolower($title) }} ini? Jurnal bank akan dihitung ulang.')">@csrf @method('DELETE')<button type="submit" class="font-semibold text-rose-700 hover:underline dark:text-rose-300">Hapus</button></form>@endif</div></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada {{ strtolower($title) }} yang cocok dengan filter.</td></tr>
                        @endforelse
                    </x-slot:body>
                </x-data-grid>
            </div>
        @endif
    </div>
</x-app-layout>
