<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Transaksi Pemasukan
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

            <!-- Card untuk Form Tambah Transaksi -->
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="incomeForm()">
                    <h2 class="text-lg font-semibold">Tambah Transaksi Baru</h2>
                    <form method="POST" action="{{ route('pemasukan.transaksi.store') }}"
                        class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                        @csrf

                        {{-- Ambil Dari Akun --}}
                        <div>
                            <label for="opening_balance_id" class="mb-2 block text-sm font-medium">Pilih Akun</label>
                            <select name="opening_balance_id" id="opening_balance_id"
                                class="block w-full rounded-md dark:border-gray-600 dark:bg-gray-700">
                                required>
                                <option value="">-- Pilih Akun --</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}"
                                        data-current-amount="{{ $account->current_amount }}">
                                        {{ $account->display_label ?? $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Jenis Pengeluaran --}}
                        <div>
                            <label for="income_type_id" class="mb-2 block text-sm font-medium">Jenis Pemasukan</label>
                            <select name="income_type_id" id="income_type_id" required
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">-- Pilih Jenis --</option>
                                @foreach ($incomeTypes as $type)
                                    <option value="{{ $type->id }}" @selected(old('income_type_id') == $type->id)>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Tanggal --}}
                        <div>
                            <label for="transaction_date" class="mb-2 block text-sm font-medium">Tanggal
                                Transaksi</label>
                            <input type="date" name="transaction_date" id="transaction_date" required
                                value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>

                        {{-- Jumlah --}}
                        <div>
                            <label for="amount_display" class="mb-2 block text-sm font-medium">Jumlah (Rp)</label>
                            {{-- Input Tampilan (String IDR) --}}
                            <input type="text" id="amount_display" x-model="amountInput" required
                                placeholder="Contoh: 50.000,75" @input.debounce.300ms="formatInput()"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                            {{-- Input Tersembunyi (Nilai String IDR untuk Backend) --}}
                            <input type="hidden" name="formatted_amount" x-bind:value="amountInput">
                        </div>

                        {{-- Deskripsi --}}
                        <div class="md:col-span-2">
                            <label for="description" class="mb-2 block text-sm font-medium">Deskripsi (Opsional)</label>
                            <textarea name="description" id="description" rows="3"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('description') }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit"
                                class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">
                                Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Card untuk Riwayat Transaksi -->
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="transactionPage()">
                    <h2 class="text-lg font-semibold">Riwayat Transaksi Pemasukan</h2>
                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Tanggal</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Akun</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Jenis</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Jumlah</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Deskripsi</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($incomes as $income)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            {{ \Carbon\Carbon::parse($income->transaction_date)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $income->openingBalance->name ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $income->incomeType->name ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">Rp
                                            {{ number_format($income->amount, 2, ',', '.') }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $income->description ?? '-' }}</td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <button @click="openEditModal({{ json_encode($income) }})"
                                                class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">Edit</button>
                                            <button @click="openDeleteModal({{ $income->id }})"
                                                class="ml-4 text-red-600 hover:text-red-900 dark:text-red-400">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6"
                                            class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Belum ada transaksi pemasukan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($incomes->hasPages())
                        <div class="mt-4">
                            {{ $incomes->links() }}
                        </div>
                    @endif

                    <!-- Modal Edit -->
                    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
                        style="display: none;">
                        <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75"></div>
                        <div class="flex min-h-screen items-center justify-center">
                            <div x-show="editModalOpen" x-transition @click.outside="editModalOpen = false"
                                class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Edit Transaksi</h3>
                                <form :action="`/pemasukan/transaksi/${editingItem.id}`" method="POST"
                                    class="mt-4 space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="mb-2 block text-sm">Pilih Akun</label>
                                        <select name="opening_balance_id" x-model="editingItem.opening_balance_id"
                                            required class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700">
                                            @foreach ($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm">Jenis Pemasukan</label>
                                        <select name="income_type_id" x-model="editingItem.income_type_id" required
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700">
                                            @foreach ($incomeTypes as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm">Tanggal</label>
                                        <input type="date" name="transaction_date"
                                            x-model="editingItem.transaction_date" required
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700">
                                    </div>
                                    <div x-data="editIncomeForm(editingItem.amount)">
                                        <label class="mb-2 block text-sm">Jumlah</label>
                                        {{-- Input Tampilan --}}
                                        <input type="text" x-model="amountInput" required
                                            @input.debounce.300ms="formatInput()"
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700">

                                        {{-- Input Tersembunyi (Dikirim ke Controller) --}}
                                        <input type="hidden" name="formatted_amount" x-bind:value="amountInput">
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm">Deskripsi</label>
                                        <textarea name="description" x-model="editingItem.description" rows="3"
                                            class="w-full rounded-md dark:border-gray-600 dark:bg-gray-700"></textarea>
                                    </div>
                                    <div class="flex justify-end space-x-2 pt-4">
                                        <button type="button" @click="editModalOpen = false"
                                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Batal</button>
                                        <button type="submit"
                                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm text-white hover:bg-blue-800">Simpan
                                            Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Hapus -->
                    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
                        style="display: none;">
                        <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75"></div>
                        <div class="flex min-h-screen items-center justify-center">
                            <div x-show="deleteModalOpen" x-transition @click.outside="deleteModalOpen = false"
                                class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Konfirmasi Hapus</h3>
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Apakah Anda yakin ingin menghapus transaksi ini? Saldo akun akan dikembalikan ke
                                    nilai semula.
                                </p>
                                <form :action="`/pemasukan/transaksi/${deletingItemId}`" method="POST"
                                    class="mt-6 flex justify-end space-x-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" @click="deleteModalOpen = false"
                                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Ya,
                                        Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function incomeForm() {
            return {
                amountInput: '{{ old('formatted_amount', '') }}',
                formatInput() {
                    let s = String(this.amountInput);
                    // 1. Hapus karakter non-digit/koma
                    s = s.replace(/[^\d,]/g, '');

                    if (!s) {
                        this.amountInput = '';
                        return;
                    }

                    // 2. Konversi ke float standar (menggunakan titik desimal)
                    const floatValue = parseFloat(s.replace(',', '.') || 0);

                    // 3. Format kembali ke string IDR (titik ribuan, koma desimal)
                    const formatter = new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    });

                    this.amountInput = formatter.format(floatValue);
                },
            }
        }

        function editIncomeForm(initialAmount) {
            // Helper untuk memformat float menjadi string IDR awal
            const formatToIDR = (value) => {
                const floatValue = parseFloat(value || 0);
                const formatter = new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                });
                return formatter.format(floatValue);
            };

            return {
                // Inisialisasi: Format nilai float dari editingItem menjadi string IDR
                amountInput: formatToIDR(initialAmount),

                formatInput() {
                    let s = String(this.amountInput);
                    s = s.replace(/[^\d,]/g, '');

                    if (!s) {
                        this.amountInput = '';
                        return;
                    }

                    const floatValue = parseFloat(s.replace(',', '.') || 0);

                    const formatter = new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    });

                    this.amountInput = formatter.format(floatValue);
                },
            }
        }

        function transactionPage() {
            return {
                editModalOpen: false,
                deleteModalOpen: false,
                editingItem: {},
                deletingItemId: null,
                openEditModal(item) {
                    // Salin data untuk menghindari perubahan langsung di tabel
                    this.editingItem = JSON.parse(JSON.stringify(item));
                    if (this.editingItem.transaction_date) {
                        this.editingItem.transaction_date = this.editingItem.transaction_date.split(' ')[0];
                    }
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
