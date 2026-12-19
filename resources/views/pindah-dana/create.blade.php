<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Pindah Dana Antar Akun
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            {{-- Notifikasi --}}
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- FORM CREATE --}}
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Formulir Pindah Dana Baru</h2>
                    <form method="POST" action="{{ route('pindah-dana.store') }}"
                        class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                        @csrf

                        {{-- Akun Sumber --}}
                        <div>
                            <label for="from_opening_balance_id" class="mb-2 block text-sm font-medium">Ambil Dana Dari
                                Akun</label>
                            <select id="from_opening_balance_id" name="from_opening_balance_id" required
                                class="block w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white form-select">
                                <option value="">-- Pilih Akun Sumber --</option>
                                @foreach ($sourceAccounts as $acc)
                                    <option value="{{ $acc->id  }}">{{ $acc->dropdown_label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Akun Tujuan --}}
                        <div>
                            <label for="to_opening_balance_id" class="mb-2 block text-sm font-medium">Pindahkan Dana Ke
                                Akun</label>
                            <select id="to_opening_balance_id" name="to_opening_balance_id" required
                                class="block w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white form-select">
                                <option value="">-- Pilih Akun Tujuan --</option>
                                @foreach ($destinationAccounts as $acc)
                                    <option value="{{ $acc->id  }}">{{ $acc->dropdown_label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Tanggal --}}
                        <div>
                            <label for="transaction_date" class="mb-2 block text-sm font-medium">Tanggal
                                Transaksi</label>
                            <input type="date" id="transaction_date" name="transaction_date" required
                                value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                                class="block w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>

                        {{-- Nominal --}}
                        <div>
                            <label for="amount" class="mb-2 block text-sm font-medium">Jumlah (Rp)</label>
                            <input type="text" id="amount" name="amount" required value="{{ old('amount') }}"
                                placeholder="contoh: 500.000"
                                class="currency-input block w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <input type="hidden" id="amount_raw" name="amount_raw">
                        </div>

                        {{-- Deskripsi --}}
                        <div class="md:col-span-2">
                            <label for="description" class="mb-2 block text-sm font-medium">Deskripsi (Opsional)</label>
                            <textarea id="description" name="description" rows="3"
                                class="block w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('description') }}</textarea>
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit"
                                class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800">
                                Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- RIWAYAT TRANSAKSI --}}
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="fundTransferPage()">
                    <h2 class="text-lg font-semibold">Riwayat Pindah Dana</h2>
                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                        Tanggal</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                        Dari Akun</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                        Ke Akun</th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                        Jumlah</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                        Deskripsi</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>

                            {{-- [PERBAIKAN] Ganti total TBODY agar sesuai Controller --}}
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-800">
                                @forelse ($history as $row)
                                    <tr>
                                        {{-- TANGGAL --}}
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                            {{ \Carbon\Carbon::parse($row->transaction_date)->format('d/m/Y') }}
                                        </td>

                                        {{-- DARI AKUN --}}
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <div>{{ $row->fromAccount->legal_number ?? '' }}</div>
                                            <div class="text-xs text-gray-400">{{ $row->fromAccount->name ?? 'N/A' }}
                                            </div>
                                        </td>

                                        {{-- KE AKUN --}}
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <div>{{ $row->toAccount->legal_number ?? '' }}</div>
                                            <div class="text-xs text-gray-400">{{ $row->toAccount->name ?? 'N/A' }}
                                            </div>
                                        </td>

                                        {{-- JUMLAH --}}
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-mono">
                                            Rp {{ number_format($row->amount, 0, ',', '.') }}
                                        </td>

                                        {{-- DESKRIPSI --}}
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $row->description ?? '-' }}
                                        </td>

                                        {{-- AKSI --}}
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button @click="openEditModal({{ json_encode($row) }})"
                                                class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">Edit</button>
                                            <button @click="openDeleteModal({{ $row->id }})"
                                                class="ml-4 text-red-600 hover:text-red-900 dark:text-red-400">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                            Belum ada riwayat pindah dana.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($history->hasPages())
                        <div class="mt-4">{{ $history->onEachSide(1)->links() }}</div>
                    @endif

                    {{-- MODAL EDIT --}}
                    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                        <div class="flex min-h-screen items-center justify-center p-4">
                            <div @click="editModalOpen = false" class="fixed inset-0 bg-gray-500/75 transition-opacity">
                            </div>
                            <div @click.stop
                                class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Edit Transaksi Pindah
                                    Dana</h3>
                                <form :action="`/pindah-dana/${editingItem.id}`" method="POST" class="mt-4 space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="mb-2 block text-sm font-medium">Dari Akun</label>
                                        <select name="from_opening_balance_id" x-model="editingItem.from_opening_balance_id" required
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                            @foreach ($sourceAccounts as $acc)
                                                <option value="{{ $acc->id  }}">{{ $acc->dropdown_label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium">Ke Akun</label>
                                        <select name="to_opening_balance_id" x-model="editingItem.to_opening_balance_id" required
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                            @foreach ($destinationAccounts as $acc)
                                                <option value="{{ $acc->id  }}">{{ $acc->dropdown_label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium">Tanggal</label>
                                        {{-- [PERBAIKAN] Ganti x-model ke 'transaction_date' --}}
                                        <input type="date" name="transaction_date"
                                            x-model="editingItem.transaction_date" required
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    <div x-data="editTransferForm(editingItem.amount)" class="mb-4">
                                        <label class="block mb-2 text-sm font-medium">Jumlah</label>

                                        {{-- ✅ Input Tampilan: Display nilai yang diformat --}}
                                        <input type="text" x-bind:value="amountDisplay"
                                            x-on:input="handleInput($event.target.value)"
                                            class="block w-full rounded-md dark:bg-gray-700 dark:text-white">

                                        {{-- ✅ Nilai asli: Dikirim ke Controller --}}
                                        <input type="hidden" name="amount_raw" x-bind:value="amountRaw">
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium">Deskripsi</label>
                                        <textarea name="description" x-model="editingItem.description" rows="3"
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                                    </div>
                                    <div class="flex justify-end space-x-2 pt-4">
                                        <button type="button" @click="editModalOpen = false"
                                            class="rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Batal</button>
                                        <button type="submit"
                                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Simpan
                                            Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- MODAL DELETE --}}
                    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                        <div class="flex min-h-screen items-center justify-center p-4">
                            <div @click="deleteModalOpen = false"
                                class="fixed inset-0 bg-gray-500/75 transition-opacity"></div>
                            <div @click.stop
                                class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Konfirmasi Hapus</h3>
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Apakah Anda yakin ingin menghapus transaksi ini? Tindakan ini tidak dapat
                                    dibatalkan.
                                </p>
                                <form :action="`/pindah-dana/${deletingItemId}`" method="POST"
                                    class="mt-6 flex justify-end space-x-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" @click="deleteModalOpen = false"
                                        class="rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">Ya,
                                        Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- SCRIPT ALPINE.JS BARU --}}
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const input = document.querySelector('.currency-input');
            const raw = document.getElementById('amount_raw');

            function formatRupiah(angka) {
                return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }

            function cleanNumber(str) {
                return str.replace(/\./g, "").replace(/[^0-9]/g, "");
            }

            input.addEventListener('input', function() {
                let cleaned = cleanNumber(this.value);
                if (cleaned === "") {
                    this.value = "";
                    raw.value = "";
                    return;
                }

                this.value = formatRupiah(cleaned);
                raw.value = cleaned; // nilai asli tanpa titik
            });

            // Saat load halaman, format ulang jika ada old() value
            if (input.value) {
                let cleaned = cleanNumber(input.value);
                input.value = formatRupiah(cleaned);
                raw.value = cleaned;
            }
        });

        function formatAmountDisplay(el) {
            let number = el.value.replace(/\D/g, ""); // ambil angka saja
            document.getElementById("amount_raw").value = number; // isi raw
            el.value = new Intl.NumberFormat("id-ID").format(number); // tampil format
        }

        document.addEventListener('DOMContentLoaded', function() {
            let display = document.getElementById('amount_display');
            if (display && display.value) {
                formatAmountDisplay(display);
            }
        });

        const formatToIDR = (value) => {
            const floatValue = parseFloat(value || 0);
            const formatter = new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });
            return formatter.format(floatValue);
        };

        function editTransferForm(initialAmount) {
            return {
                amountRaw: initialAmount,
                amountDisplay: formatToIDR(initialAmount),

                handleInput(newValue) {
                    let s = String(newValue).replace(/[^\d,]/g, '');

                    if (!s) {
                        this.amountRaw = 0;
                        this.amountDisplay = '';
                        return;
                    }

                    const floatValue = parseFloat(s.replace(',', '.') || 0);
                    this.amountRaw = floatValue;

                    const formatter = new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    });
                    this.amountDisplay = formatter.format(floatValue);
                }
            }
        }

        function fundTransferPage() {
            return {
                editModalOpen: false,
                deleteModalOpen: false,
                editingItem: {},
                deletingItemId: null,

                openEditModal(item) {
                    // Salin data item
                    let editableItem = JSON.parse(JSON.stringify(item));

                    // [PERBAIKAN] Ubah format tanggal 'transaction_date' menjadi 'Y-m-d' untuk input
                    if (editableItem.transaction_date) {
                        // Hanya ambil bagian tanggal (asumsi format dari DB adalah YYYY-MM-DD HH:MM:SS)
                        editableItem.transaction_date = editableItem.transaction_date.split(' ')[0];
                    }

                    // Simpan data yang sudah diperbaiki ke scope Alpine
                    this.editingItem = editableItem;
                    this.editModalOpen = true;
                },

                openDeleteModal(id) {
                    this.deletingItemId = id;
                    this.deleteModalOpen = true;
                }
            }
        }
    </script>
</x-app-layout>
