@php
    $gift = $gift ?? null;
    $replyToGift = $replyToGift ?? null;
    $lockedDirection = $lockedDirection ?? false;
    $direction = old('direction', $direction ?? $gift?->direction ?? 'received');
    $selectedPerson = old('person_id', $personId ?? $gift?->person_id ?? '');
    $selectedParent = old('reply_to_gift_id', $replyToGift?->id ?? $gift?->reply_to_gift_id ?? '');
    $expenseAction = old('expense_action', $gift?->expense_id ? 'link' : 'none');
    $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] placeholder:text-[var(--mw-muted)] focus:border-teal-500 focus:ring-teal-500';
    $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
@endphp
<div class="space-y-6" x-data="{ direction: @js($direction), expenseAction: @js($expenseAction) }" x-init="$watch('direction', value => { if (value === 'received') expenseAction = 'none' })">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="gift-person" class="{{ $labelClass }}">Kontak *</label>
            @if ($lockedDirection)
                <input type="hidden" name="person_id" value="{{ $selectedPerson }}">
                <div class="{{ $fieldClass }} px-3 py-2.5">{{ $people->firstWhere('id', (int) $selectedPerson)?->name ?? 'Kontak tidak tersedia' }}</div>
            @else
                <select id="gift-person" name="person_id" required class="{{ $fieldClass }}">
                    <option value="">Pilih kontak</option>
                    @foreach ($people as $person)<option value="{{ $person->id }}" @selected((string) $selectedPerson === (string) $person->id)>{{ $person->name }}</option>@endforeach
                </select>
            @endif
            @error('person_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="gift-direction" class="{{ $labelClass }}">Arah hadiah *</label>
            @if ($lockedDirection)
                <input type="hidden" name="direction" value="given">
                <div class="{{ $fieldClass }} px-3 py-2.5">Diberikan</div>
            @else
                <select id="gift-direction" name="direction" required x-model="direction" class="{{ $fieldClass }}">
                    <option value="received">Diterima</option><option value="given">Diberikan</option>
                </select>
            @endif
            @error('direction')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="gift-parent" class="{{ $labelClass }}">Membalas kode hadiah <span class="font-normal text-[var(--mw-muted)]">(opsional)</span></label>
        @if ($replyToGift ?? false)
            <input type="hidden" name="reply_to_gift_id" value="{{ $replyToGift->id }}">
            <div class="{{ $fieldClass }} px-3 py-2.5">{{ $replyToGift->code }} · {{ $replyToGift->person?->name ?? 'Kontak' }}</div>
        @else
            <select id="gift-parent" name="reply_to_gift_id" class="{{ $fieldClass }}">
                <option value="">Tidak ada — hadiah mandiri</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected((string) $selectedParent === (string) $parent->id)>{{ $parent->code }} · {{ $parent->direction === 'received' ? 'Diterima dari' : 'Diberikan kepada' }} {{ $parent->person?->name ?? 'Kontak' }}</option>
                @endforeach
            </select>
        @endif
        <p class="mt-1.5 text-xs text-[var(--mw-muted)]">Jika Anda memberi lebih dulu, biarkan kosong. Hadiah itu dapat menjadi induk saat ada balasan berikutnya.</p>
        @error('reply_to_gift_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="gift-type" class="{{ $labelClass }}">Bentuk hadiah</label>
            <select id="gift-type" name="gift_type" class="{{ $fieldClass }}">
                <option value="item" @selected(old('gift_type', $gift?->gift_type ?? 'item') === 'item')>Barang</option>
                <option value="cash" @selected(old('gift_type', $gift?->gift_type) === 'cash')>Uang</option>
                <option value="service" @selected(old('gift_type', $gift?->gift_type) === 'service')>Jasa</option>
            </select>
        </div>
        <div>
            <label for="gift-date" class="{{ $labelClass }}">Tanggal hadiah</label>
            <input id="gift-date" type="date" name="gift_date" value="{{ old('gift_date', $gift?->gift_date?->toDateString() ?? now('Asia/Jakarta')->toDateString()) }}" class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="gift-value" class="{{ $labelClass }}">Nilai perkiraan</label>
            <input id="gift-value" type="number" min="0" name="estimated_value" value="{{ old('estimated_value', $gift?->estimated_value) }}" placeholder="Opsional" class="{{ $fieldClass }}">
        </div>
        <div class="sm:col-span-3">
            <label for="gift-event" class="{{ $labelClass }}">Acara</label>
            <input id="gift-event" type="text" name="event" value="{{ old('event', $gift?->event) }}" maxlength="191" placeholder="Contoh: ulang tahun, pernikahan" class="{{ $fieldClass }}">
        </div>
        <div class="sm:col-span-3">
            <label for="gift-note" class="{{ $labelClass }}">Catatan</label>
            <textarea id="gift-note" name="note" rows="3" placeholder="Detail hadiah atau alasan" class="{{ $fieldClass }}">{{ old('note', $gift?->note) }}</textarea>
        </div>
    </div>

    <section x-show="direction === 'given'" x-cloak class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-bg)]/40 p-5">
        <h3 class="font-bold text-[var(--mw-ink)]">Hubungkan dengan pengeluaran</h3>
        <p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih transaksi yang sudah ada atau buat pengeluaran baru. Nilai hadiah tidak dihitung ulang sebagai arus kas.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <label class="flex items-center gap-2 text-sm text-[var(--mw-ink)]"><input type="radio" name="expense_action" value="none" x-model="expenseAction" class="text-teal-600">Tanpa pengeluaran</label>
            <label class="flex items-center gap-2 text-sm text-[var(--mw-ink)]"><input type="radio" name="expense_action" value="link" x-model="expenseAction" class="text-teal-600">Tautkan yang ada</label>
            @if ($canCreateExpense)<label class="flex items-center gap-2 text-sm text-[var(--mw-ink)]"><input type="radio" name="expense_action" value="create" x-model="expenseAction" class="text-teal-600">Buat pengeluaran</label>@endif
        </div>
        <div x-show="expenseAction === 'link'" x-cloak class="mt-4">
            <label for="gift-expense" class="{{ $labelClass }}">Transaksi pengeluaran *</label>
            <select id="gift-expense" name="expense_id" :disabled="direction !== 'given' || expenseAction !== 'link'" :required="direction === 'given' && expenseAction === 'link'" class="{{ $fieldClass }}">
                <option value="">Pilih transaksi</option>
                @foreach ($expenses as $expense)
                    <option value="{{ $expense->id }}" @selected((string) old('expense_id', $gift?->expense_id) === (string) $expense->id)>{{ $expense->transaction_date?->format('d M Y') }} · {{ $expense->openingBalance?->name ?? 'Akun' }} · Rp {{ number_format((float) $expense->amount, 0, ',', '.') }} · {{ $expense->description }}{{ $expense->trashed() ? ' (dihapus)' : '' }}</option>
                @endforeach
            </select>
            @error('expense_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        @if ($canCreateExpense)
            <div x-show="expenseAction === 'create'" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $labelClass }}">Akun sumber *</label><select name="new_expense_opening_balance_id" :disabled="direction !== 'given' || expenseAction !== 'create'" :required="direction === 'given' && expenseAction === 'create'" class="{{ $fieldClass }}"><option value="">Pilih akun</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(old('new_expense_opening_balance_id') == $account->id)>{{ $account->name }}</option>@endforeach</select></div>
                <div><label class="{{ $labelClass }}">Jenis pengeluaran *</label><select name="new_expense_type_id" :disabled="direction !== 'given' || expenseAction !== 'create'" :required="direction === 'given' && expenseAction === 'create'" class="{{ $fieldClass }}"><option value="">Pilih jenis</option>@foreach ($expenseTypes as $type)<option value="{{ $type->id }}" @selected(old('new_expense_type_id') == $type->id)>{{ $type->name }}</option>@endforeach</select></div>
                <div><label class="{{ $labelClass }}">Nominal pengeluaran *</label><input type="number" min="0.01" step="0.01" name="new_expense_amount" value="{{ old('new_expense_amount') }}" :disabled="direction !== 'given' || expenseAction !== 'create'" :required="direction === 'given' && expenseAction === 'create'" class="{{ $fieldClass }}"></div>
                <div><label class="{{ $labelClass }}">Tanggal pengeluaran *</label><input type="date" name="new_expense_date" value="{{ old('new_expense_date', now('Asia/Jakarta')->toDateString()) }}" :disabled="direction !== 'given' || expenseAction !== 'create'" :required="direction === 'given' && expenseAction === 'create'" class="{{ $fieldClass }}"></div>
                <div class="sm:col-span-2"><label class="{{ $labelClass }}">Keterangan pengeluaran</label><input type="text" name="new_expense_description" maxlength="255" value="{{ old('new_expense_description') }}" :disabled="direction !== 'given' || expenseAction !== 'create'" placeholder="Contoh: kado ulang tahun" class="{{ $fieldClass }}"></div>
                @foreach (['new_expense_opening_balance_id', 'new_expense_type_id', 'new_expense_amount', 'new_expense_date', 'new_expense_description'] as $field)
                    @error($field)<p class="text-xs text-red-600 sm:col-span-2">{{ $message }}</p>@enderror
                @endforeach
            </div>
        @endif
        @error('expense_action')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
    </section>

    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--mw-line)] pt-5">
        <a href="{{ route('gifts.index', ['tab' => $direction]) }}" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</a>
        <button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">{{ $gift ? 'Simpan perubahan' : 'Simpan hadiah' }}</button>
    </div>
</div>
