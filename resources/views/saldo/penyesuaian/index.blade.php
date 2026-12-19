<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Penyesuaian Saldo Awal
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

            <div class="mb-8 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="adjustmentForm()">
                    <h2 class="text-lg font-semibold">Formulir Penyesuaian</h2>
                    <form method="POST" action="{{ route('saldo.penyesuaian.store') }}" class="mt-4 space-y-6">
                        @csrf
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label for="opening_balance_id" class="mb-2 block text-sm font-medium">Pilih
                                    Saldo</label>
                                <select name="opening_balance_id" x-model="selectedAccountId"
                                    @change="fetchCurrentBalance()" required
                                    class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="">-- Pilih --</option>
                                    @foreach ($balances as $balance)
                                        <option value="{{ $balance->id }}"
                                            data-current-amount="{{ $balance->current_amount }}">
                                            {{ $balance->name }} (Saldo: Rp
                                            {{ number_format($balance->current_amount, 2, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="adjustment_date" class="mb-2 block text-sm font-medium">Tanggal</label>
                                <input type="date" name="adjustment_date" value="{{ now()->format('Y-m-d') }}"
                                    required
                                    class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label for="direction" class="mb-2 block text-sm font-medium">Perubahan</label>
                                <div class="flex space-x-4">
                                    <label class="flex items-center">
                                        <input type="radio" name="direction" value="plus" x-model="direction"
                                            @change="recalc()"
                                            class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="ml-2">Tambah</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="direction" value="minus" x-model="direction"
                                            @change="recalc()"
                                            class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="ml-2">Kurangi</span>
                                    </label>
                                </div>
                            </div>
                            <div>
                                <label for="amount" class="mb-2 block text-sm font-medium">Jumlah (IDR)</label>
                                <input type="text" name="amount_display"
                                    @input.debounce.300ms="formatInput(); recalc()" x-model="amountInput" required
                                    placeholder="50.000,75"
                                    class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <input type="hidden" name="formatted_amount" x-model="amount">
                            </div>
                        </div>

                        <div>
                            <label for="reason" class="mb-2 block text-sm font-medium">Alasan (opsional)</label>
                            <textarea name="reason" rows="3" placeholder="Contoh: koreksi input"
                                class="block w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                        </div>

                        <div class="grid grid-cols-3 gap-4 rounded-lg bg-gray-100 p-4 dark:bg-gray-900/50">
                            <div class="text-center">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Saldo Saat Ini</span>
                                <p class="text-lg font-semibold" x-text="formatIDR(currentBalance)"></p>
                            </div>
                            <div class="text-center">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Perubahan</span>
                                <p class="text-lg font-semibold"
                                    :class="adjustmentAmount !== 0 && newBalance < 0 ? 'text-red-500' : (
                                        direction === 'plus' ? 'text-green-500' : 'text-yellow-500')"
                                    x-text="formatIDR(adjustmentAmount, true)"></p>
                            </div>
                            <div class="text-center">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Saldo Baru (Pratinjau)</span>
                                <p class="text-lg font-semibold" :class="{ 'text-red-500': newBalance < 0 }"
                                    x-text="formatIDR(newBalance)"></p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">
                                Simpan Penyesuaian
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100" x-data="historyTable()" x-init="load()">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Riwayat Semua Penyesuaian</h2>
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center space-x-2 text-sm">
                                <label for="perPageHistory" class="text-gray-400">Baris:</label>
                                <select x-model="perPage" @change="load()" id="perPageHistory"
                                    class="rounded-md border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                            <input type="text" x-model="search" @input.debounce.500ms="load()"
                                placeholder="Cari berdasarkan nama/alasan..."
                                class="w-full rounded-md border-gray-300 bg-gray-50 text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white md:w-64">
                        </div>
                    </div>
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
                                        Perubahan</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Jumlah</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Alasan</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Dibuat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                <template x-if="loading">
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">Memuat...</td>
                                    </tr>
                                </template>
                                <template x-if="!loading && rows.length === 0">
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">Tidak ada
                                            riwayat.</td>
                                    </tr>
                                </template>
                                <template x-for="row in rows" :key="row.id">
                                    <tr>
                                        <td
                                            class="px-6 py-4"x-text="new Date(row.adjustment_date).toLocaleDateString('id-ID')">
                                        </td>
                                        <td class="px-6 py-4">
                                            <div x-text="row.opening_balance.name"></div>
                                            <div class="text-xs text-gray-400" x-text="row.opening_balance.user.name">
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="rounded-full px-2 py-1 text-xs font-semibold"
                                                :class="row.direction === 'plus' ?
                                                    'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' :
                                                    'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300'"
                                                x-text="row.direction === 'plus' ? 'Tambah' : 'Kurang'">
                                            </span>
                                        </td>
                                        <td class="px-6 py-4" x-text="formatIDR(row.amount)"></td>
                                        <td class="px-6 py-4" x-text="row.reason || '-'"></td>
                                        <td class="px-6 py-4 text-xs text-gray-400"
                                            x-text="new Date(row.created_at).toLocaleString('id-ID')"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 flex items-center justify-between" x-show="!loading && meta.total > 0">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Menampilkan <span x-text="meta.from || 0"></span> sampai <span
                                x-text="meta.to || 0"></span> dari <span x-text="meta.total || 0"></span> hasil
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
        function adjustmentForm() {
            return {
                balances: @json($balances),
                selectedAccountId: '',
                currentBalance: 0,
                direction: 'plus',
                amountInput: '',
                get amount() {
                    // Mengembalikan string mentah dari input display, misal "50.000,75"
                    return this.amountInput;
                },
                get amountForCalculation() {
                    // Digunakan hanya untuk preview Saldo Baru di frontend
                    let s = String(this.amountInput).replace(/[^\d,]/g, '').replace(',', '.');
                    return parseFloat(s) || 0;
                },
                get adjustmentAmount() {
                    const amount = this.amountForCalculation;
                    if (this.direction === 'plus') return amount;
                    if (this.direction === 'minus') return -amount;
                    return 0;
                },
                get newBalance() {
                    // Baris ini sekarang menjadi satu-satunya definisi yang benar
                    return this.currentBalance + this.adjustmentAmount;
                },

                // --- FUNGSI BARU UNTUK MEMFORMAT TAMPILAN INPUT ---
                formatInput() {
                    let s = String(this.amountInput);
                    // 1. Hapus karakter non-digit/koma
                    s = s.replace(/[^\d,]/g, '');

                    // 2. Cek apakah ada nilai
                    if (!s) {
                        this.amountInput = '';
                        return;
                    }

                    // 3. Konversi ke float standar (menggunakan titik desimal)
                    // PENTING: Gunakan toLocaleString untuk format IDR
                    const floatValue = parseFloat(s.replace(',', '.') || 0);

                    // 4. Format kembali ke string IDR (titik ribuan, koma desimal)
                    // Hapus desimal .00 dari format default NumberFormat jika angkanya bulat
                    const formatter = new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0, // Mulai dari 0
                        maximumFractionDigits: 2 // Maksimal 2
                    });

                    this.amountInput = formatter.format(floatValue);
                },
                fetchCurrentBalance() {
                    const selected = this.balances.find(b => b.id == this.selectedAccountId);
                    this.currentBalance = selected ? parseFloat(selected.current_amount) : 0;
                    this.recalc();
                },
                formatIDR(value, withSign = false) {
                    const formatted = new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        minimumFractionDigits: 2
                    }).format(value || 0);
                    if (withSign && value > 0) return `+ ${formatted}`;
                    if (withSign && value < 0) return `- ${formatted.replace('Rp-', 'Rp ')}`;
                    return formatted;
                },
                recalc() {
                    // This function is now just a placeholder for reactive updates
                }
            }
        }

        function historyTable() {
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
                    const endpoint = new URL(url || `{{ route('saldo.penyesuaian.history-all') }}`);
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
                        console.error('Error fetching history:', error);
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
                }
            }
        }
    </script>
</x-app-layout>
