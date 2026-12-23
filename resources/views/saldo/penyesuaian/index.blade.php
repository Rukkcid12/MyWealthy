<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows('saldo.penyesuaian.store') ?? false;
        $canViewOpening = $access?->allows('saldo.awal.index') ?? false;
        $tab = request('tab') === 'history' || ! $canCreate ? 'history' : 'entry';
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $columns = [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
            ['key' => 'bank', 'label' => 'Akun bank', 'type' => 'text'],
            ['key' => 'number', 'label' => 'Nomor rekening', 'type' => 'text'],
            ['key' => 'owner', 'label' => 'Pemilik', 'type' => 'text'],
            ['key' => 'type', 'label' => 'Kode', 'type' => 'text'],
            ['key' => 'amount', 'label' => 'Nominal bertanda', 'type' => 'number'],
            ['key' => 'description', 'label' => 'Keterangan', 'type' => 'text'],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="adjustmentPreview()">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi bank · PT / PK</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Penyesuaian Saldo</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Koreksi saldo akun dengan transaksi PT untuk tambah atau PK untuk kurang. Perubahan masuk ke jurnal dan memperbarui saldo bulanan.</p>

        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200"><strong>Periksa kembali data berikut:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <nav class="mt-8 flex gap-1 border-b border-[var(--mw-line)]" aria-label="Bagian penyesuaian saldo">
            @if ($canCreate)<a href="{{ route('saldo.penyesuaian.index') }}" @if ($tab === 'entry') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'entry' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Penyesuaian baru</a>@endif
            <a href="{{ route('saldo.penyesuaian.index', ['tab' => 'history']) }}" @if ($tab === 'history') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'history' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Riwayat PT / PK</a>
        </nav>

        @if ($tab === 'entry')
            <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Catat penyesuaian</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih akun yang sudah memiliki saldo awal, lalu isi nominal dan alasan koreksi.</p>
                @if ($accounts->isEmpty())
                    <div class="mt-5 rounded-xl border border-[var(--mw-line)] bg-teal-50/60 px-4 py-5 text-sm text-[var(--mw-muted)] dark:bg-teal-900/15">Belum ada akun dengan saldo awal. @if ($canViewOpening)<a href="{{ route('saldo.awal.index') }}" class="font-bold text-teal-700 hover:underline dark:text-teal-300">Catat Saldo Awal</a> terlebih dahulu.@endif</div>
                @else
                    <form method="POST" action="{{ route('saldo.penyesuaian.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div><label for="opening_balance_id" class="{{ $labelClass }}">Akun bank *</label><select id="opening_balance_id" name="opening_balance_id" x-ref="account" x-model="accountId" required class="{{ $fieldClass }}"><option value="">Pilih akun bank</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" data-balance="{{ $account->current_amount }}" @selected(old('opening_balance_id') == $account->id)>{{ $account->name }}{{ $account->bank?->bank_id ? ' · '.$account->bank->bank_id : '' }} · {{ $account->user?->name ?? 'Pemilik tidak ditemukan' }}</option>@endforeach</select></div>
                        <div><label for="adjustment_date" class="{{ $labelClass }}">Tanggal transaksi *</label><input id="adjustment_date" type="date" name="adjustment_date" value="{{ old('adjustment_date', now()->toDateString()) }}" required class="{{ $fieldClass }}"></div>
                        <div><span class="{{ $labelClass }}">Jenis penyesuaian *</span><div class="mt-3 flex flex-wrap gap-4 text-sm font-semibold text-[var(--mw-ink)]"><label class="flex items-center gap-2"><input type="radio" name="direction" value="plus" x-model="direction" @checked(old('direction', 'plus') === 'plus') class="text-teal-600 focus:ring-teal-500">PT · Tambah</label><label class="flex items-center gap-2"><input type="radio" name="direction" value="minus" x-model="direction" @checked(old('direction') === 'minus') class="text-teal-600 focus:ring-teal-500">PK · Kurang</label></div></div>
                        <div><label for="amount" class="{{ $labelClass }}">Nominal (Rp) *</label><input id="amount" type="number" inputmode="decimal" name="amount" x-model="amount" value="{{ old('amount') }}" min="0.01" step="0.01" placeholder="0.00" required class="{{ $fieldClass }}"></div>
                        <div class="sm:col-span-2"><label for="reason" class="{{ $labelClass }}">Keterangan / alasan *</label><textarea id="reason" name="reason" rows="2" maxlength="255" required placeholder="Contoh: koreksi saldo berdasarkan mutasi bank" class="{{ $fieldClass }}">{{ old('reason') }}</textarea></div>
                        <div class="sm:col-span-2 grid gap-3 rounded-xl bg-teal-50/60 p-4 text-sm dark:bg-teal-900/15 sm:grid-cols-3"><div><span class="text-[var(--mw-muted)]">Saldo saat ini</span><strong class="mt-1 block text-[var(--mw-ink)]" x-text="money(currentBalance)"></strong></div><div><span class="text-[var(--mw-muted)]">Dampak transaksi</span><strong class="mt-1 block" :class="direction === 'plus' ? 'text-teal-700' : 'text-red-600'" x-text="(direction === 'plus' ? '+' : '−') + money(Number(amount) || 0)"></strong></div><div><span class="text-[var(--mw-muted)]">Perkiraan saldo akhir</span><strong class="mt-1 block text-[var(--mw-ink)]" x-text="money(projectedBalance)"></strong></div></div>
                        <div class="sm:col-span-2 flex justify-end border-t border-[var(--mw-line)] pt-4"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan penyesuaian</button></div>
                    </form>
                @endif
            </section>
        @else
            <div class="mt-6">
                <x-data-grid id="adjustment-grid" :rows="$history" :action="route('saldo.penyesuaian.index')" :grid-columns="$columns" title="Riwayat jurnal penyesuaian" description="Data PT dan PK dibaca dari bank_tran dan ikut dihitung dalam bank_balance." search-placeholder="Cari akun, rekening, pemilik, atau alasan...">
                    <x-slot:hidden><input type="hidden" name="tab" value="history"></x-slot:hidden>
                    <x-slot:filters>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun bank<select name="account" class="{{ $fieldClass }}"><option value="">Semua akun</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account') == $account->id)>{{ $account->name }} · {{ $account->user?->name }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Kode<select name="type" class="{{ $fieldClass }}"><option value="">PT dan PK</option><option value="PT" @selected(request('type') === 'PT')>PT · Tambah</option><option value="PK" @selected(request('type') === 'PK')>PK · Kurang</option></select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan<select name="sort" class="{{ $fieldClass }}"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option><option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option></select></label>
                    </x-slot:filters>
                    <x-slot:head><tr><x-data-grid.heading label="Tanggal" field="date" /><x-data-grid.heading label="Bank / rekening" field="bank" /><x-data-grid.heading label="Pemilik" field="owner" /><x-data-grid.heading label="Kode" field="type" /><x-data-grid.heading label="Keterangan" field="description" /><x-data-grid.heading label="Nominal" field="amount" align="right" /><x-data-grid.heading label="Tanggal entry" /></tr></x-slot:head>
                    <x-slot:body>
                        @forelse ($history as $row)
                            <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15"><td class="whitespace-nowrap px-4 py-4">{{ $row->transaction_date->format('d/m/Y') }}</td><td class="px-4 py-4"><span class="font-semibold">{{ $row->bank_name }}</span><span class="block text-xs text-[var(--mw-muted)]">{{ $row->account_number ?: 'Tanpa nomor rekening' }}</span></td><td class="px-4 py-4">{{ $row->owner_name }}</td><td class="px-4 py-4"><span class="rounded-lg px-2 py-1 text-xs font-bold {{ $row->transaction_type === 'PT' ? 'bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-200' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-200' }}">{{ $row->transaction_type }}</span></td><td class="max-w-[260px] truncate px-4 py-4 text-[var(--mw-muted)]" title="{{ $row->description }}">{{ $row->description ?: '—' }}</td><td class="whitespace-nowrap px-4 py-4 text-right font-bold {{ (float) $row->nominal >= 0 ? 'text-teal-700 dark:text-teal-300' : 'text-red-600 dark:text-red-300' }}">{{ (float) $row->nominal >= 0 ? '+' : '−' }} Rp {{ number_format(abs((float) $row->nominal), 2, ',', '.') }}</td><td class="whitespace-nowrap px-4 py-4 text-xs text-[var(--mw-muted)]">{{ $row->entry_at->format('d/m/Y H:i') }}</td></tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada penyesuaian saldo yang cocok dengan filter.</td></tr>
                        @endforelse
                    </x-slot:body>
                </x-data-grid>
            </div>
        @endif
    </div>
    <script>
        function adjustmentPreview() {
            return {
                accountId: @js(old('opening_balance_id', '')),
                direction: @js(old('direction', 'plus')),
                amount: @js(old('amount', '')),
                get currentBalance() { this.accountId; return Number(this.$refs.account?.selectedOptions?.[0]?.dataset.balance || 0); },
                get projectedBalance() { return this.currentBalance + (this.direction === 'plus' ? 1 : -1) * (Number(this.amount) || 0); },
                money(value) { return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2 }).format(value); }
            };
        }
    </script>
</x-app-layout>
