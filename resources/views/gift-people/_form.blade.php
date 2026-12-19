<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div>
        <label class="mb-2 block text-sm font-medium">Nama</label>
        <input type="text" name="name" required
            value="{{ old('name', $giftPerson->name ?? '') }}"
            class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                   dark:border-gray-600 dark:bg-gray-700 dark:text-white">
        @error('name') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="mb-2 block text-sm font-medium">Hubungan (opsional)</label>
        <input type="text" name="relationship"
            value="{{ old('relationship', $giftPerson->relationship ?? '') }}"
            placeholder="teman, saudara, tetangga..."
            class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900
                   dark:border-gray-600 dark:bg-gray-700 dark:text-white">
        @error('relationship') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
    </div>

    <div class="md:col-span-2">
        <button type="submit"
            class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">
            Simpan
        </button>
        <a href="{{ route('gift-people.index') }}"
            class="ml-3 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50
                   dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
            Batal
        </a>
    </div>
</div>
