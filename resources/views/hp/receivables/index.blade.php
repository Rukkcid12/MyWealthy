{{-- resources/views/hp/receivables/index.blade.php --}}
@extends('layouts.app')

@section('content')
    @php
        $fmt = fn($n) => 'Rp ' . number_format((float) ($n ?? 0), 0, ',', '.');
        $q = $q ?? '';

        // Definisikan base style untuk form agar konsisten
        $inputStyle =
            'block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm';
        $labelStyle = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
        $buttonPrimary =
            'rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800';
        $buttonDanger = 'rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700';
        $buttonSecondary =
            'rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600';
    @endphp

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-8">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Piutang</h1>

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

        {{-- Form Tambah Transaksi Piutang (Create) --}}
        <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
            <div class="p-6 text-gray-900 dark:text-gray-100" x-data="receivableForm('{{ old('amount_raw', '') }}')">
                <h2 class="text-lg font-semibold mb-4">Tambah Piutang Baru (Pencairan Dana)</h2>

                <form method="POST" action="{{ route('hp.receivables.store') }}"
                    class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    @csrf

                    {{-- Ambil Dari Akun (Sumber Dana) --}}
                    <div>
                        <label for="opening_balance_id" class="{{ $labelStyle }}">Ambil Dari Akun (Sumber Dana)</label>
                        <select id="opening_balance_id" name="opening_balance_id" required class="{{ $inputStyle }}">
                            <option value="">-- Pilih Akun --</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}"
                                    {{ old('opening_balance_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->display_label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Pihak Debitur --}}
                    <div>
                        <label for="debtor_party_id" class="{{ $labelStyle }}">Pihak Debitur</label>
                        <select id="debtor_party_id" name="debtor_party_id" required class="{{ $inputStyle }}">
                            <option value="">-- Pilih Debitur --</option>
                            @foreach ($parties as $p)
                                <option value="{{ $p->id }}"
                                    {{ old('debtor_party_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tanggal Pinjam --}}
                    <div>
                        <label for="transaction_date" class="{{ $labelStyle }}">Tanggal Pinjam</label>
                        <input type="date" id="transaction_date" name="transaction_date" required
                            value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="{{ $inputStyle }}">
                    </div>

                    {{-- Jumlah Pokok (loan_amount) --}}
                    <div>
                        <label for="amount" class="{{ $labelStyle }}">Jumlah Pinjaman (Rp)</label>
                        <input type="text" id="amount" x-model="amountInput" @input="formatInput"
                            name="formatted_amount" required placeholder="Contoh: 5.000.000" class="{{ $inputStyle }}">
                        <input type="hidden" name="amount_raw" :value="cleanNumber(amountInput)">
                    </div>

                    {{-- Due Date --}}
                    <div>
                        <label for="due_date" class="{{ $labelStyle }}">Tanggal Jatuh Tempo (Opsional)</label>
                        <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}"
                            class="{{ $inputStyle }}">
                    </div>

                    {{-- Deskripsi/Catatan (2 kolom) --}}
                    <div class="md:col-span-2">
                        <label for="comment" class="{{ $labelStyle }}">Catatan / Keterangan</label>
                        <textarea id="comment" name="comment" rows="3" class="{{ $inputStyle }}">{{ old('comment') }}</textarea>
                    </div>

                    <input type="hidden" name="toggleDisburse" value="1">

                    {{-- Submit --}}
                    <div class="md:col-span-2">
                        <button type="submit" class="{{ $buttonPrimary }} w-full sm:w-auto">
                            Simpan Piutang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Riwayat Piutang (Table) --}}
        <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
            <div class="p-6 text-gray-900 dark:text-gray-100" x-data="receivablePage()">
                <h2 class="text-lg font-semibold mb-4">Daftar Piutang</h2>

                <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Tanggal Pinjam</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Pihak (Debitur)</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Akun Sumber</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Pokok</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Sisa</th>
                                <th
                                    class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                    Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                            @forelse ($receivables as $r)
                                @php
                                    $sisa = $r->getOutstandingPrincipalAttribute() ?? 0;
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        {{ optional($r->transaction_date)->format('d M Y') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        {{ $r->party->name ?? 'N/A' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $r->openingBalance->name ?? 'N/A' }}</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white text-right font-mono">
                                        {{ $fmt($r->loan_amount) }}</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold {{ $sisa > 0 ? 'text-amber-500' : 'text-emerald-500' }}">
                                        {{ $fmt($sisa) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end space-x-2">
                                            <button @click="openEditModal({{ json_encode($r) }})"
                                                class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400">Edit</button>
                                            @if ($sisa == $r->loan_amount)
                                                <button @click="openDeleteModal({{ $r->id }})"
                                                    class="text-red-600 hover:text-red-900 dark:text-red-400">Hapus</button>
                                            @else
                                                {{-- Menonaktifkan Hapus jika sudah ada pembayaran --}}
                                                <span
                                                    class="text-gray-400 dark:text-gray-600 cursor-not-allowed text-xs">Hapus</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada
                                        data piutang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (isset($receivables) && $receivables->hasPages())
                    <div class="mt-6">
                        {{ $receivables->links() }}
                    </div>
                @endif

                {{-- MODAL EDIT --}}
                <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex min-h-screen items-center justify-center p-4">
                        <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75"></div>
                        <div x-show="editModalOpen" @click.outside="editModalOpen = false" x-trap.noscroll="editModalOpen"
                            class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                            <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-gray-100" id="modal-title">
                                Edit Piutang</h3>

                            {{-- Membungkus form dengan Alpine data untuk input formatter --}}
                            <div x-data="editReceivableForm(editingItem.loan_amount || 0)">
                                <form :action="`/hp/piutang/${editingItem.id}`" method="POST" class="mt-4 space-y-4">
                                    @csrf
                                    @method('PUT')
                                    {{-- Field Edit (struktur sama dengan Create) --}}
                                    <div>
                                        <label class="{{ $labelStyle }}">Akun Sumber</label>
                                        <select name="opening_balance_id" x-model="editingItem.opening_balance_id"
                                            required class="{{ $inputStyle }}">
                                            @foreach ($accounts as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->display_label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="{{ $labelStyle }}">Pihak Debitur</label>
                                        <select name="debtor_party_id" x-model="editingItem.debtor_party_id" required
                                            class="{{ $inputStyle }}">
                                            @foreach ($parties as $p)
                                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="{{ $labelStyle }}">Tanggal Pinjam</label>
                                        <input type="date" name="transaction_date"
                                            x-model="editingItem.transaction_date" required class="{{ $inputStyle }}">
                                    </div>

                                    <div>
                                        <label for="edit_amount" class="{{ $labelStyle }}">Jumlah Pinjaman (Rp)</label>
                                        <input type="text" id="edit_amount" x-model="amountInput"
                                            @input="formatInput" name="formatted_amount" required
                                            class="{{ $inputStyle }}">
                                        <input type="hidden" name="amount_raw" :value="cleanNumber(amountInput)">
                                    </div>

                                    <div>
                                        <label class="{{ $labelStyle }}">Tanggal Jatuh Tempo</label>
                                        <input type="date" name="due_date" x-model="editingItem.due_date"
                                            class="{{ $inputStyle }}">
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="{{ $labelStyle }}">Catatan</label>
                                        <textarea name="comment" x-model="editingItem.comment" rows="3" class="{{ $inputStyle }}"></textarea>
                                    </div>

                                    <div class="flex justify-end space-x-2 pt-4 md:col-span-2">
                                        <button type="button" @click="editModalOpen = false"
                                            class="{{ $buttonSecondary }}">Batal</button>
                                        <button type="submit" class="{{ $buttonPrimary }}">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- MODAL DELETE --}}
                <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex min-h-screen items-center justify-center p-4">
                        <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-500/75"></div>
                        <div x-show="deleteModalOpen" @click.outside="deleteModalOpen = false"
                            class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Konfirmasi Hapus</h3>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Apakah Anda yakin ingin menghapus piutang ini? Tindakan ini tidak dapat dibatalkan.
                            </p>
                            <form :action="`/hp/piutang/${deletingItemId}`" method="POST"
                                class="mt-6 flex justify-end space-x-2">
                                @csrf
                                @method('DELETE')
                                <button type="button" @click="deleteModalOpen = false"
                                    class="{{ $buttonSecondary }}">Batal</button>
                                <button type="submit" class="{{ $buttonDanger }}">Ya, Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        // Helper function untuk memformat/membersihkan angka (Konsisten dengan modul lain)
        const formatToIDR = (value) => {
            if (!value) return '';
            let cleaned = String(value).replace(/[^0-9]/g, "");
            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(cleaned);
        };

        const cleanNumber = (s) => String(s).replace(/[^0-9]/g, "");

        function inputFormatter(initialRawValue) {
            return {
                amountInput: formatToIDR(initialRawValue),
                cleanNumber(s) {
                    return cleanNumber(s);
                },

                formatInput() {
                    let s = String(this.amountInput);
                    let cleaned = cleanNumber(s);

                    if (cleaned === "") {
                        this.amountInput = "";
                        return;
                    }

                    const formatter = new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    });

                    this.amountInput = formatter.format(cleaned);
                },
            }
        }

        // Form Tambah
        function receivableForm(initialRawValue) {
            return {
                ...inputFormatter(initialRawValue),
            }
        }

        // Form Edit
        function editReceivableForm(initialAmount) {
            return {
                ...inputFormatter(initialAmount),
            }
        }

        // Page Logic untuk Modal
        function receivablePage() {
            return {
                editModalOpen: false,
                deleteModalOpen: false,
                editingItem: {},
                deletingItemId: null,

                openEditModal(item) {
                    // 1. Salin data
                    let editableItem = JSON.parse(JSON.stringify(item));

                    // 2. Format Tanggal (YYYY-MM-DD)
                    if (editableItem.transaction_date) {
                        editableItem.transaction_date = editableItem.transaction_date.split('T')[0];
                    }
                    if (editableItem.due_date) {
                        editableItem.due_date = editableItem.due_date.split('T')[0];
                    }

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
@endsection
