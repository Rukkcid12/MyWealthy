@php
    $isPayable = $kind === 'payable';
    $routeName = $isPayable ? 'payment' : 'cash-receipts';
    $debtField = $isPayable ? 'payable_id' : 'receivable_id';
    $label = $isPayable ? 'Pembayaran Utang' : 'Penerimaan Piutang';
    $code = $isPayable ? 'HK' : 'PM';
    $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
@endphp
<x-app-layout>
    <div class="mx-auto max-w-3xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <a href="{{ route($routeName.'.index') }}" class="text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">← Kembali ke riwayat</a>
        <p class="mt-6 text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi bank · {{ $code }}</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)]">{{ $record->exists ? 'Ubah' : 'Catat' }} {{ $label }}</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">{{ $isPayable ? 'Dana keluar dari akun bank dan mengurangi sisa utang.' : 'Dana masuk ke akun bank dan mengurangi sisa piutang.' }}</p>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <strong>Periksa kembali data:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $record->exists ? route($routeName.'.update', $record) : route($routeName.'.store') }}" class="mt-6 grid gap-5 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:grid-cols-2 sm:p-6">
            @csrf
            @if ($record->exists) @method('PUT') @endif
            <div class="sm:col-span-2">
                <label for="debt_id" class="block text-sm font-semibold text-[var(--mw-ink)]">{{ $isPayable ? 'Utang kepada kreditur' : 'Piutang kepada debitur' }} *</label>
                <select id="debt_id" name="{{ $debtField }}" required class="{{ $fieldClass }}">
                    <option value="">Pilih {{ $isPayable ? 'utang' : 'piutang' }}</option>
                    @foreach ($debts as $debt)
                        <option value="{{ $debt->id }}" @selected(old($debtField, $record->{$debtField} ?? request($debtField)) == $debt->id)>
                            #{{ $debt->id }} · {{ $debt->party?->name ?? 'Tanpa nama' }} · Sisa Rp {{ number_format((float) ($isPayable ? $debt->outstanding_principal : $debt->remaining_amount), 2, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-[var(--mw-muted)]">Jumlah tidak boleh melebihi sisa tagihan. Saat mengubah transaksi, pembayaran ini dikecualikan dari perhitungan sisa.</p>
            </div>
            <div class="sm:col-span-2">
                <label for="opening_balance_id" class="block text-sm font-semibold text-[var(--mw-ink)]">{{ $isPayable ? 'Akun bank sumber dana' : 'Akun bank penerima' }} *</label>
                <select id="opening_balance_id" name="opening_balance_id" required class="{{ $fieldClass }}">
                    <option value="">Pilih akun bank</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected(old('opening_balance_id', $record->opening_balance_id) == $account->id)>{{ $account->bank?->bank_name ?? $account->name }} · {{ $account->bank?->bank_id ?: 'Tanpa nomor rekening' }} · {{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="paid_at" class="block text-sm font-semibold text-[var(--mw-ink)]">Tanggal transaksi *</label><input id="paid_at" name="paid_at" type="date" required value="{{ old('paid_at', $record->paid_at?->format('Y-m-d') ?? now()->toDateString()) }}" class="{{ $fieldClass }}"></div>
            <div><label for="amount" class="block text-sm font-semibold text-[var(--mw-ink)]">Nominal (Rp) *</label><input id="amount" name="amount" type="number" inputmode="decimal" min="0.01" step="0.01" required value="{{ old('amount', $record->amount) }}" class="{{ $fieldClass }}"></div>
            <div><label for="reference" class="block text-sm font-semibold text-[var(--mw-ink)]">Referensi</label><input id="reference" name="reference" type="text" maxlength="255" value="{{ old('reference', $record->reference) }}" class="{{ $fieldClass }}"></div>
            <div><label for="note" class="block text-sm font-semibold text-[var(--mw-ink)]">Keterangan</label><input id="note" name="note" type="text" maxlength="2000" value="{{ old('note', $record->note) }}" class="{{ $fieldClass }}"></div>
            <div class="flex justify-end border-t border-[var(--mw-line)] pt-5 sm:col-span-2"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">{{ $record->exists ? 'Simpan perubahan' : 'Catat transaksi '.$code }}</button></div>
        </form>
    </div>
</x-app-layout>
