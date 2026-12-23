<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows('saldo.awal.store') ?? false;
        $canViewBank = $access?->allows('cashbank.index') ?? false;
        $tab = request('tab') === 'history' || ! $canCreate ? 'history' : 'entry';
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $columns = [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
            ['key' => 'bank', 'label' => 'Akun bank', 'type' => 'text'],
            ['key' => 'number', 'label' => 'Nomor rekening', 'type' => 'text'],
            ['key' => 'owner', 'label' => 'Pemilik', 'type' => 'text'],
            ['key' => 'amount', 'label' => 'Nominal SA', 'type' => 'number'],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi bank · SA</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Saldo Awal</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Tetapkan titik awal satu kali untuk setiap akun bank. Saldo awal menjadi transaksi SA di jurnal bank dan dasar saldo bulanan.</p>

        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200"><strong>Periksa kembali data berikut:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <nav class="mt-8 flex gap-1 border-b border-[var(--mw-line)]" aria-label="Bagian saldo awal">
            @if ($canCreate)<a href="{{ route('saldo.awal.index', ['bank_id' => request('bank_id')]) }}" @if ($tab === 'entry') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'entry' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Catat saldo awal</a>@endif
            <a href="{{ route('saldo.awal.index', ['tab' => 'history']) }}" @if ($tab === 'history') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'history' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Akun tercatat</a>
        </nav>

        @if ($tab === 'entry')
            <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Catat saldo awal</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih bank yang sudah memiliki pemilik. Nominal wajib diisi; isi 0 jika akun belum memiliki saldo.</p>
                @if ($banks->isEmpty())
                    <div class="mt-5 rounded-xl border border-[var(--mw-line)] bg-teal-50/60 px-4 py-5 text-sm text-[var(--mw-muted)] dark:bg-teal-900/15">Semua bank yang tersedia sudah memiliki saldo awal. @if ($canViewBank)<a href="{{ route('cashbank.index') }}" class="font-bold text-teal-700 hover:underline dark:text-teal-300">Buka Master Bank</a> untuk menambah akun baru.@endif</div>
                @else
                    <form method="POST" action="{{ route('saldo.awal.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div><label for="bank_id" class="{{ $labelClass }}">Akun bank *</label><select id="bank_id" name="bank_id" required class="{{ $fieldClass }}"><option value="">Pilih bank dan pemilik</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}" @selected(old('bank_id', request('bank_id')) == $bank->id)>{{ $bank->bank_name }}{{ $bank->bank_id ? ' · '.$bank->bank_id : '' }} · {{ $bank->user?->name ?? 'Pemilik tidak ditemukan' }}</option>@endforeach</select></div>
                        <div><label for="effective_date" class="{{ $labelClass }}">Tanggal transaksi *</label><input id="effective_date" type="date" name="effective_date" value="{{ old('effective_date', now()->toDateString()) }}" required class="{{ $fieldClass }}"></div>
                        <div><label for="opening_amount" class="{{ $labelClass }}">Nominal saldo awal (Rp) *</label><input id="opening_amount" type="number" inputmode="decimal" name="opening_amount" value="{{ old('opening_amount') }}" min="0" step="0.01" placeholder="0" required class="{{ $fieldClass }}"><p class="mt-1.5 text-xs text-[var(--mw-muted)]">Nilai 0 diperbolehkan, kosong tidak.</p></div>
                        <div><label for="notes" class="{{ $labelClass }}">Keterangan</label><textarea id="notes" name="notes" rows="2" maxlength="255" class="{{ $fieldClass }}">{{ old('notes') }}</textarea></div>
                        <div class="sm:col-span-2 flex justify-end border-t border-[var(--mw-line)] pt-4"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan transaksi SA</button></div>
                    </form>
                @endif
            </section>
        @else
            <div class="mt-6">
                <x-data-grid id="opening-grid" :rows="$accounts" :action="route('saldo.awal.index')" :grid-columns="$columns" title="Saldo awal per akun" description="Nominal SA tercatat di bank_tran; saldo terkini dihitung dari seluruh transaksi akun." search-placeholder="Cari akun, rekening, pemilik, atau catatan...">
                    <x-slot:hidden><input type="hidden" name="tab" value="history"></x-slot:hidden>
                    <x-slot:filters><label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan<select name="sort" class="{{ $fieldClass }}"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option><option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option></select></label></x-slot:filters>
                    <x-slot:head><tr><x-data-grid.heading label="Tanggal" field="date" /><x-data-grid.heading label="Bank / rekening" field="bank" /><x-data-grid.heading label="Pemilik" field="owner" /><x-data-grid.heading label="Kode" /><x-data-grid.heading label="Keterangan" /><x-data-grid.heading label="Saldo awal" field="amount" align="right" /><x-data-grid.heading label="Saldo terkini" align="right" /></tr></x-slot:head>
                    <x-slot:body>
                        @forelse ($accounts as $account)
                            <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                                <td class="whitespace-nowrap px-4 py-4">{{ $account->effective_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-4"><span class="font-semibold">{{ $account->name }}</span><span class="block text-xs text-[var(--mw-muted)]">{{ $account->bank?->bank_id ?: 'Tanpa nomor rekening' }}</span></td>
                                <td class="px-4 py-4">{{ $account->user?->name ?? 'Pemilik tidak ditemukan' }}</td>
                                <td class="px-4 py-4"><span class="rounded-lg bg-teal-50 px-2 py-1 text-xs font-bold text-teal-700 dark:bg-teal-900/30 dark:text-teal-200">SA</span></td>
                                <td class="max-w-[240px] truncate px-4 py-4 text-[var(--mw-muted)]" title="{{ $account->notes }}">{{ $account->notes ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-semibold">Rp {{ number_format((float) $account->opening_amount, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-extrabold text-teal-700 dark:text-teal-300">Rp {{ number_format((float) $account->current_amount, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada saldo awal yang cocok dengan filter.</td></tr>
                        @endforelse
                    </x-slot:body>
                </x-data-grid>
            </div>
        @endif
    </div>
</x-app-layout>
