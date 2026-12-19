<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Saldo Awal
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

            <!-- Card untuk Form Tambah Saldo Awal -->
            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Tambah Saldo Awal</h2>
                    <form method="POST" action="{{ route('saldo.awal.store') }}"
                        class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                        @csrf
                        <div>
                            <label for="bank_id" class="mb-2 block text-sm font-medium">Nama Bank</label>
                            <select id="bank_id" name="bank_id" required
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value=""> Pilih Bank </option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>
                                        {{ $bank->bank_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="effective_date" class="mb-2 block text-sm font-medium">Tanggal Efektif</label>
                            <input type="date" id="effective_date" name="effective_date"
                                value="{{ old('effective_date', now()->format('Y-m-d')) }}" required
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label for="category" class="mb-2 block text-sm font-medium">Kategori</label>
                            <select id="category" name="category" required
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value=""> Pilih Kategori </option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(old('category') == $category)>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div x-data="{ amount: '{{ old('opening_amount') }}' }" x-init="amount = formatNumberForInput(amount)">

                                <label for="opening_amount_display" class="mb-2 block text-sm font-medium">
                                    Saldo Awal (IDR)
                                </label>

                                <input type="text" id="opening_amount_display" x-model="amount"
                                    @input="amount = formatNumberForInput(amount)" required
                                    placeholder="contoh: 1.000.000,50"
                                    class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                                {{-- Input Tersembunyi untuk mengirim nilai bersih ke Controller --}}
                                <input type="hidden" name="opening_amount" :value="cleanNumber(amount)">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label for="notes" class="mb-2 block text-sm font-medium">Catatan (opsional)</label>
                            <textarea id="notes" name="notes" rows="3"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('notes') }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit"
                                class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">
                                Simpan Saldo Awal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Card untuk Daftar Saldo -->
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="openingBalanceTable()" x-init="load()">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Daftar Saldo Awal</h2>
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center space-x-2 text-sm">
                                <label for="perPage" class="text-gray-400">Baris:</label>
                                <select x-model="perPage" @change="load()" id="perPage"
                                    class="rounded-md border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                            <input type="text" x-model="search" @input.debounce.500ms="load()" placeholder="Cari..."
                                class="w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white md:w-64">
                        </div>
                    </div>
                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Pemilik Bank</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Nama Bank</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Kategori</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Tgl. Efektif</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Catatan</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Saldo Awal</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Saldo Terkini</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                <template x-if="loading">
                                    <tr>
                                        <td colspan="8"
                                            class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Memuat data...</td>
                                    </tr>
                                </template>
                                <template x-if="!loading && rows.length === 0">
                                    <tr>
                                        <td colspan="8"
                                            class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">Tidak
                                            ada data.</td>
                                    </tr>
                                </template>
                                <template x-for="row in rows" :key="row.id">
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400"
                                            x-text="row.user.name"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-white"
                                            x-text="row.name"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400"
                                            x-text="row.category"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400"
                                            x-text="formatDate(row.effective_date)"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400"
                                            x-text="row.notes || '-'"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400"
                                            x-text="formatIDR(row.opening_amount)"></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-gray-900 dark:text-white"
                                            x-text="formatIDR(row.current_amount)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination -->
                    <div class="mt-4 flex items-center justify-between" x-show="!loading && meta.total > 0">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Menampilkan <span x-text="meta.from || 0"></span> sampai <span
                                x-text="meta.to || 0"></span>
                            dari <span x-text="meta.total || 0"></span> hasil
                        </p>
                        <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm">
                            <template x-for="(link, index) in meta.links" :key="index">
                                <button @click="load(link.url)" :disabled="!link.url"
                                    class="relative inline-flex items-center border px-4 py-2 text-sm font-medium focus:z-20 disabled:opacity-50"
                                    :class="{
                                        'bg-blue-600 text-white': link.active,
                                        'bg-white text-gray-500 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700':
                                            !link.active,
                                        'rounded-l-md': index === 0,
                                        'rounded-r-md': index === meta.links.length - 1,
                                    }">
                                    <span x-html="link.label"></span>
                                </button>
                            </template>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Fungsi untuk membersihkan dan memformat angka untuk tampilan input
        function formatNumberForInput(value) {
            if (!value) return '';

            // 1. Bersihkan nilai: Hapus semua karakter non-angka kecuali koma (,)
            // Koma digunakan sebagai penanda desimal
            let cleanValue = String(value).replace(/[^\d,]/g, '');

            // 2. Pisahkan bagian integer dan desimal
            const parts = cleanValue.split(',');
            let integerPart = parts[0];
            const decimalPart = parts.length > 1 ? ',' + parts[1] : '';

            // 3. Tambahkan pemisah ribuan (titik) pada bagian integer
            // Hapus titik/koma yang sudah ada (hanya di integer) untuk mencegah format ganda
            integerPart = integerPart.replace(/\./g, '');

            // Tambahkan titik sebagai pemisah ribuan
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");

            return formattedInteger + decimalPart;
        }

        // Fungsi untuk membersihkan angka dari format ribuan/desimal tampilan
        // (Mengubah format ID: 1.000.000,50 menjadi format DB: 1000000.50)
        function cleanNumber(formattedValue) {
            if (!formattedValue) return '';

            // 1. Hapus semua titik (pemisah ribuan)
            let cleaned = String(formattedValue).replace(/\./g, '');

            // 2. Ganti koma desimal menjadi titik desimal (standar PHP/Laravel/DB)
            cleaned = cleaned.replace(/,/g, '.');

            return cleaned;
        }

        function openingBalanceTable() {
            return {
                search: '',
                perPage: 10,
                loading: true,
                rows: [],
                meta: {
                    links: []
                },
                async load(url = null) {
                    this.loading = true;
                    const endpoint = new URL(url || `{{ route('saldo.awal.table') }}`);
                    endpoint.searchParams.set('search', this.search);
                    endpoint.searchParams.set('per_page', this.perPage);
                    try {
                        const response = await fetch(endpoint, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        const data = await response.json();
                        this.rows = data.data || [];
                        this.meta = {
                            from: data.from,
                            to: data.to,
                            total: data.total,
                            links: data.links
                        };
                    } catch (error) {
                        console.error('Error fetching data:', error);
                        this.rows = [];
                        this.meta = {
                            links: []
                        };
                    } finally {
                        this.loading = false;
                    }
                },

                formatIDR(value) {
                    return new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        minimumFractionDigits: 2
                    }).format(value || 0);
                },
                formatDate(dateString) {
                    if (!dateString) return '';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric'
                    });
                }
            }
        }
    </script>
</x-app-layout>
