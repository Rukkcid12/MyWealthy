@php
    // aman untuk create/edit
    $gift = $gift ?? null;

    $isEdit = !is_null($gift) && !empty($gift->id);

    $dir = old('direction', $direction ?? ($gift->direction ?? 'received'));

    $selectedPerson = old('gift_person_id', $personId ?? ($gift->gift_person_id ?? ''));
    $selectedType   = old('gift_type', $gift->gift_type ?? '');

    // date nullable
    $giftDate = old(
        'gift_date',
        !empty($gift?->gift_date) ? $gift->gift_date->toDateString() : ''
    );

    $event = old('event', $gift->event ?? '');

    // DB kamu kolomnya "note"
    $note = old('note', $gift->note ?? '');

    $estimatedValue = old('estimated_value', $gift->estimated_value ?? '');

    $relatedGiftId = old('related_gift_id', $gift->related_gift_id ?? '');
@endphp

<div class="space-y-6">

    {{-- Orang + Arah --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Orang</label>
            <select name="gift_person_id" required
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <option value="">-- Pilih Orang --</option>
                @foreach ($people as $p)
                    <option value="{{ $p->id }}" @selected((string)$selectedPerson === (string)$p->id)>
                        {{ $p->name }}{{ $p->relationship ? ' - '.$p->relationship : '' }}
                    </option>
                @endforeach
            </select>
            @error('gift_person_id') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Arah</label>
            <select name="direction" required
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <option value="received" @selected($dir === 'received')>Diterima dari dia</option>
                <option value="given" @selected($dir === 'given')>Diberikan ke dia</option>
            </select>
            @error('direction') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- Tipe + Tanggal + Acara --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                Tipe kado <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
            </label>
            <select name="gift_type"
              class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                     dark:border-gray-600 dark:bg-gray-700 dark:text-white">
              <option value="">-- Tidak diisi --</option>
              <option value="cash" @selected($selectedType === 'cash')>Uang</option>
              <option value="item" @selected($selectedType === 'item')>Barang</option>
              <option value="service" @selected($selectedType === 'service')>Jasa</option>
            </select>
            @error('gift_type') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                Tanggal <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
            </label>
            <input type="date" name="gift_date" value="{{ $giftDate }}"
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('gift_date') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                Acara <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
            </label>
            <input type="text" name="event" value="{{ $event }}" maxlength="191"
                placeholder="Ultah, syukuran, dll"
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('event') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- Catatan --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
            Catatan <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
        </label>
        <textarea name="note" rows="3"
            class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                   dark:border-gray-600 dark:bg-gray-700 dark:text-white"
            placeholder="boleh kosong...">{{ $note }}</textarea>
        @error('note') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- Nilai + Related --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                Nilai estimasi <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
            </label>
            <input type="number" min="0" name="estimated_value" value="{{ $estimatedValue }}"
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('estimated_value') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                Related Gift ID <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional, advanced)</span>
            </label>
            <input type="number" min="1" name="related_gift_id" value="{{ $relatedGiftId }}"
                placeholder="biarkan kosong"
                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                       dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('related_gift_id') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex flex-wrap items-center gap-2 pt-2">
        <button type="submit"
            class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>

        <a href="{{ route('gifts.index', ['tab' => $dir]) }}"
            class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50
                   dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
            Batal
        </a>
    </div>
</div>