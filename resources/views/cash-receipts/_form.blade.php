@csrf
@if ($cashReceipt->exists)
    @method('PUT')
@endif

<div class="space-y-6">

    {{-- Piutang --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Piutang
        </label>
        <select name="receivable_id"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">-- Pilih Piutang --</option>
            @foreach ($receivables as $r)
                @php
                    $pokok = (int) $r->loan_amount;
                    $bayar = (int) $r->payment_amount;
                    $sisa = $pokok - $bayar;
                @endphp

                <option value="{{ $r->id }}" @selected(old('receivable_id', $cashReceipt->receivable_id) == $r->id)>
                    {{ $r->id }} - {{ $r->party->name }}
                    (Pokok: Rp {{ number_format($pokok, 0, ',', '.') }},
                    Kurang Bayar: Rp {{ number_format($sisa, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- Akun Penerimaan (Opening Balance) --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Diterima ke Akun
        </label>
        <select name="opening_balance_id"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">-- Pilih Akun --</option>
            @foreach ($accounts as $acc)
                <option value="{{ $acc->id }}" @selected(old('opening_balance_id', $cashReceipt->opening_balance_id) == $acc->id)>
                    {{ $acc->legal_number ?? '' }} {{ $acc->name }}
                    (Saldo: {{ number_format($acc->current_amount ?? 0, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- Tanggal Bayar --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Tanggal Pembayaran
        </label>
        <input type="date" name="paid_at"
            value="{{ old('paid_at', optional($cashReceipt->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                      dark:border-gray-600 dark:bg-gray-700 dark:text-white">
    </div>

    {{-- Jumlah --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Jumlah (Rp)</label>
        {{-- INPUT YANG DILIHAT USER --}}
        <input type="text" id="amount_display"
            class=" block w-full rounded-md border-gray-300 text-sm shadow-sm
                      dark:border-gray-600 dark:bg-gray-700 dark:text-white"
            placeholder="contoh: 250.000" value="{{ old('amount', $cashReceipt->amount ?? '') }}">

        {{-- INPUT YANG DIKIRIM KE SERVER --}}
        <input type="hidden" name="amount" id="amount_raw" value="{{ old('amount', $cashReceipt->amount ?? '') }}">
    </div>

    {{-- Catatan --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Catatan (opsional)
        </label>
        <textarea name="note" rows="3"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                         dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('note', $cashReceipt->note) }}</textarea>
    </div>

    {{-- Tombol --}}
    <div class="pt-2">
        <button type="submit"
            class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium
                   text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500
                   dark:bg-blue-600 dark:hover:bg-blue-700">
            Simpan
        </button>
    </div>
</div>

{{-- JS format rupiah sederhana (boleh pakai script yang sama dengan modul lain) --}}
<script>
    document.getElementById('amount_display').addEventListener('input', function(e) {
        let raw = e.target.value.replace(/\./g, '').replace(/,/g, '');
        document.getElementById('amount_raw').value = raw;

        // Format tampilan dengan titik ribuan
        if (!isNaN(raw) && raw !== "") {
            e.target.value = new Intl.NumberFormat('id-ID').format(raw);
        }
    });
</script>
