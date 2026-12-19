@csrf
@if ($payment->exists)
    @method('PUT')
@endif

<div class="space-y-6">

    {{-- PILIH HUTANG --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Pilih Hutang
        </label>

        <select name="payable_id"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                   dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">-- Pilih Hutang --</option>

            @foreach ($payables as $r)
                @php
                    $pokok = (int) $r->loan_amount;
                    $sisa = (int) $r->outstanding_principal; // FIX
                @endphp

                <option value="{{ $r->id }}" @selected(old('payable_id', $payment->payable_id) == $r->id)>
                    {{ $r->id }} - {{ $r->party->name }}
                    (Pokok: Rp {{ number_format($pokok, 0, ',', '.') }},
                    Sisa: Rp {{ number_format($sisa, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- AKUN SUMBER PEMBAYARAN --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Dibayar dari Akun
        </label>

        <select name="opening_balance_id"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">-- Pilih Akun --</option>

            @foreach ($accounts as $acc)
                <option value="{{ $acc->id }}" @selected(old('opening_balance_id', $payment->opening_balance_id) == $acc->id)>
                    {{ $acc->legal_number }} {{ $acc->name }}
                    (Saldo: Rp {{ number_format($acc->current_amount ?? 0, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- TANGGAL PEMBAYARAN --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Tanggal Pembayaran
        </label>

        <input type="date" name="paid_at"
            value="{{ old('paid_at', optional($payment->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                      dark:border-gray-600 dark:bg-gray-700 dark:text-white">
    </div>

    {{-- JUMLAH --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Jumlah (Rp)
        </label>

        <input type="text" id="amount_display"
            class="block w-full rounded-md border-gray-300 text-sm shadow-sm
                   dark:border-gray-600 dark:bg-gray-700 dark:text-white"
            placeholder="contoh: 250.000" value="{{ old('amount', $payment->amount ?? '') }}">

        <input type="hidden" name="amount" id="amount_raw" value="{{ old('amount', $payment->amount ?? '') }}">
    </div>

    {{-- CATATAN --}}
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Catatan (opsional)
        </label>
        <textarea name="note" rows="3"
            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm
                         dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('note', $payment->note) }}</textarea>
    </div>

    {{-- BUTTON --}}
    <div class="pt-2">
        <button type="submit"
            class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium
                   text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500
                   dark:bg-blue-600 dark:hover:bg-blue-700">
            Simpan
        </button>
    </div>

</div>

{{-- JS FORMAT RIBUAN --}}
<script>
    document.getElementById('amount_display').addEventListener('input', function(e) {
        let raw = e.target.value.replace(/\./g, '').replace(/,/g, '');
        document.getElementById('amount_raw').value = raw;

        if (!isNaN(raw) && raw !== "") {
            e.target.value = new Intl.NumberFormat('id-ID').format(raw);
        }
    });
</script>
