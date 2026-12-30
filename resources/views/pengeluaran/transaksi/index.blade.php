<x-app-layout>
    @php
        $menuAccess = request()->attributes->get('menuAccess');
        $canCreate = $menuAccess?->allows('pengeluaran.transaksi.store') ?? false;
        $canEdit = $menuAccess?->allows('pengeluaran.transaksi.update') ?? false;
        $canDelete = $menuAccess?->allows('pengeluaran.transaksi.destroy') ?? false;
        $canManageTypes = $menuAccess?->allows('pengeluaran.jenis.index') ?? false;
        $canReplyGift = $menuAccess?->allows('gifts.reply.store') ?? false;
        $showActions = $canEdit || $canDelete;
        $tab = request('tab') === 'history' || !$canCreate ? 'history' : 'entry';
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] placeholder:text-[var(--mw-muted)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $filterColumns = [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
            ['key' => 'account', 'label' => 'Akun', 'type' => 'text'],
            ['key' => 'type', 'label' => 'Jenis', 'type' => 'text'],
            ['key' => 'amount', 'label' => 'Jumlah', 'type' => 'number'],
            ['key' => 'description', 'label' => 'Catatan', 'type' => 'text'],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="expensePage()">
        @include('gifts._close_prompt')
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Arus kas keluar</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Pengeluaran</h1>
                <p class="mt-2 text-sm text-[var(--mw-muted)]">Catat uang keluar dan temukan transaksinya dengan cepat.</p>
            </div>
            @if ($canManageTypes)
                <a href="{{ route('pengeluaran.jenis.index') }}" class="inline-flex items-center rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)] transition hover:border-teal-300 hover:text-teal-700">Kelola jenis pengeluaran <span aria-hidden="true" class="ml-2">↗</span></a>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="mt-7 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-rose-700 bg-gradient-to-br from-rose-700 to-rose-600 p-5 text-white shadow-sm">
                <p class="text-sm font-medium text-rose-100">Keluar bulan ini</p>
                <strong class="mt-3 block text-2xl font-extrabold tracking-tight">Rp {{ number_format((float) $monthTotal, 0, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-rose-100">{{ now()->locale('id')->translatedFormat('F Y') }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm">
                <p class="text-sm font-medium text-[var(--mw-muted)]">Transaksi bulan ini</p>
                <strong class="mt-3 block text-2xl font-extrabold text-[var(--mw-ink)]">{{ number_format($monthCount, 0, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-[var(--mw-muted)]">Catatan pengeluaran bulan berjalan</p>
            </div>
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm">
                <p class="text-sm font-medium text-[var(--mw-muted)]">Total riwayat</p>
                <strong class="mt-3 block text-2xl font-extrabold text-[var(--mw-ink)]">{{ number_format($totalCount, 0, ',', '.') }}</strong>
                <p class="mt-2 text-xs text-[var(--mw-muted)]">Semua transaksi milik Anda</p>
            </div>
        </div>

        <nav class="mt-8 flex gap-1 border-b border-[var(--mw-line)]" aria-label="Bagian pengeluaran">
            @if ($canCreate)
            <a href="{{ route('pengeluaran.transaksi.index', ['tab' => 'entry']) }}" @if ($tab === 'entry') aria-current="page" @endif
                class="border-b-2 px-4 py-3 text-sm font-bold transition {{ $tab === 'entry' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)] hover:text-[var(--mw-ink)]' }}">Catat pengeluaran</a>
            @endif
            <a href="{{ route('pengeluaran.transaksi.index', ['tab' => 'history']) }}" @if ($tab === 'history') aria-current="page" @endif
                class="border-b-2 px-4 py-3 text-sm font-bold transition {{ $tab === 'history' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)] hover:text-[var(--mw-ink)]' }}">Riwayat transaksi</a>
        </nav>

        @if ($tab === 'entry')
            <div class="mt-6 grid items-start gap-5 lg:grid-cols-[minmax(0,1.65fr)_minmax(280px,1fr)]">
                <section class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-7">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--mw-ink)]">Pengeluaran baru</h2>
                        <p class="mt-1 text-sm text-[var(--mw-muted)]">Isi detail transaksi. Saldo akun akan dihitung ulang otomatis.</p>
                    </div>
                    <form method="POST" action="{{ route('pengeluaran.transaksi.store') }}" class="mt-6 grid gap-5 sm:grid-cols-2" x-data="{ isGiftReply: {{ old('is_gift_reply') ? 'true' : 'false' }} }">
                        @csrf
                        <div>
                            <label for="opening_balance_id" class="{{ $labelClass }}">Ambil dari akun <span class="text-red-500">*</span></label>
                            <select name="opening_balance_id" id="opening_balance_id" required class="{{ $fieldClass }}">
                                <option value="">Pilih akun sumber</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" @selected(old('opening_balance_id') == $account->id)>{{ $account->display_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="expense_type_id" class="{{ $labelClass }}">Jenis pengeluaran <span class="text-red-500">*</span></label>
                            <select name="expense_type_id" id="expense_type_id" required class="{{ $fieldClass }}">
                                <option value="">Pilih jenis</option>
                                @foreach ($expenseTypes as $type)
                                    <option value="{{ $type->id }}" @selected(old('expense_type_id') == $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="transaction_date" class="{{ $labelClass }}">Tanggal transaksi <span class="text-red-500">*</span></label>
                            <input type="date" name="transaction_date" id="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="{{ $fieldClass }}">
                        </div>
                        <div>
                            <label for="amount_display" class="{{ $labelClass }}">Nominal <span class="text-red-500">*</span></label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm font-bold text-teal-700 dark:text-teal-300">Rp</span>
                                <input id="amount_display" type="text" inputmode="decimal" autocomplete="off" required placeholder="0" x-model="amountInput"
                                    @input="amountInput = formatAmount($event.target.value)"
                                    class="block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] py-2.5 pl-11 pr-4 text-sm font-bold text-[var(--mw-ink)] placeholder:text-[var(--mw-muted)] focus:border-teal-500 focus:ring-teal-500">
                                <input type="hidden" name="formatted_amount" :value="amountInput">
                            </div>
                            <p class="mt-1.5 text-xs text-[var(--mw-muted)]">Contoh: 1.250.000 atau 1.250.000,50</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="description" class="{{ $labelClass }}">Catatan <span class="font-normal text-[var(--mw-muted)]">(opsional)</span></label>
                            <textarea name="description" id="description" rows="3" placeholder="Contoh: belanja kebutuhan bulanan" class="{{ $fieldClass }}">{{ old('description') }}</textarea>
                        </div>
                        @if ($canReplyGift)
                        <div class="sm:col-span-2 rounded-xl border border-[var(--mw-line)] bg-[var(--mw-bg)]/40 p-4">
                            <label class="flex items-center gap-3 text-sm font-semibold text-[var(--mw-ink)]">
                                <input type="checkbox" name="is_gift_reply" value="1" x-model="isGiftReply" class="rounded border-[var(--mw-line)] text-teal-600 focus:ring-teal-500">
                                Ini untuk hadiah / balas budi
                            </label>
                            <p class="mt-1 text-xs text-[var(--mw-muted)]">Centang jika pengeluaran ini membiayai balasan untuk hadiah diterima yang masih outstanding.</p>
                            <div x-show="isGiftReply" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="gift_parent_id" class="{{ $labelClass }}">Kode hadiah outstanding *</label>
                                    <select name="gift_parent_id" id="gift_parent_id" :disabled="!isGiftReply" :required="isGiftReply" class="{{ $fieldClass }}">
                                        <option value="">Pilih kode hadiah diterima</option>
                                        @foreach ($outstandingGifts as $gift)
                                            <option value="{{ $gift->id }}" @selected(old('gift_parent_id') == $gift->id)>{{ $gift->code }} · {{ $gift->person?->name ?? 'Kontak tidak tersedia' }} · {{ $gift->gift_date?->format('d M Y') ?? 'Tanpa tanggal' }}</option>
                                        @endforeach
                                    </select>
                                    @error('gift_parent_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="gift_type" class="{{ $labelClass }}">Bentuk hadiah</label>
                                    <select name="gift_type" id="gift_type" :disabled="!isGiftReply" class="{{ $fieldClass }}">
                                        <option value="item" @selected(old('gift_type', 'item') === 'item')>Barang</option>
                                        <option value="cash" @selected(old('gift_type') === 'cash')>Uang</option>
                                        <option value="service" @selected(old('gift_type') === 'service')>Jasa</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--mw-line)] pt-5">
                            <p class="text-xs text-[var(--mw-muted)]">Pastikan akun dan nominal sudah benar.</p>
                            <button type="submit" class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-teal-700">Simpan pengeluaran</button>
                        </div>
                    </form>
                </section>
                <aside class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-rose-100 text-xl text-rose-700 dark:bg-rose-900/30 dark:text-rose-300" aria-hidden="true">↗</span>
                    <h2 class="mt-4 text-base font-bold text-[var(--mw-ink)]">Terkendali sejak dicatat</h2>
                    <p class="mt-2 text-sm leading-6 text-[var(--mw-muted)]">Pilih akun sumber dan jenis pengeluaran agar ringkasan keuangan serta laporan mudah dibaca.</p>
                    <a href="{{ route('pengeluaran.transaksi.index', ['tab' => 'history']) }}" class="mt-5 inline-flex text-sm font-bold text-teal-700 hover:underline dark:text-teal-300">Lihat riwayat transaksi →</a>
                </aside>
            </div>
        @else
            <div class="mt-6">
                <x-data-grid id="expense-history" :rows="$expenses" :action="route('pengeluaran.transaksi.index')"
                    :reset-url="route('pengeluaran.transaksi.index', ['tab' => 'history'])" :grid-columns="$filterColumns"
                    title="Riwayat pengeluaran" description="Cari, saring, dan kelola transaksi yang pernah dicatat."
                    search-placeholder="Cari catatan, akun, atau jenis...">
                    <x-slot:hidden><input type="hidden" name="tab" value="history"></x-slot:hidden>
                    <x-slot:filters>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun
                            <select name="account" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Semua akun</option>
                                @foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account') == $account->id)>{{ $account->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Jenis
                            <select name="type" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Semua jenis</option>
                                @foreach ($expenseTypes as $type)<option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Dari tanggal
                            <input type="date" name="date_from" value="{{ is_string(request('date_from')) ? request('date_from') : '' }}" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                        </label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Sampai tanggal
                            <input type="date" name="date_to" value="{{ is_string(request('date_to')) ? request('date_to') : '' }}" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                        </label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan
                            <select name="sort" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option>
                                <option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option>
                                <option value="amount_high" @selected(request('sort') === 'amount_high')>Nominal terbesar</option>
                                <option value="amount_low" @selected(request('sort') === 'amount_low')>Nominal terkecil</option>
                            </select>
                        </label>
                    </x-slot:filters>
                    <x-slot:head>
                        <tr>
                            <x-data-grid.heading label="Tanggal" field="date" />
                            <x-data-grid.heading label="Akun" field="account" />
                            <x-data-grid.heading label="Jenis" field="type" />
                            <x-data-grid.heading label="Catatan" field="description" />
                            <x-data-grid.heading label="Jumlah" field="amount" align="right" />
                            @if ($showActions)<x-data-grid.heading label="Aksi" align="right" />@endif
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        @forelse ($expenses as $expense)
                            <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                                <td class="whitespace-nowrap px-4 py-4 font-medium">{{ $expense->transaction_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $expense->openingBalance->name ?? 'Akun dihapus' }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $expense->expenseType->name ?? 'Jenis dihapus' }}</td>
                                <td class="max-w-[280px] px-4 py-4 text-[var(--mw-muted)]"><span class="block truncate" title="{{ $expense->description }}">{{ $expense->description ?: '—' }}</span>@foreach ($expense->gifts as $gift)@if ($menuAccess?->allows('gifts.edit'))<a href="{{ route('gifts.edit', $gift) }}" class="mt-1 block text-xs font-bold text-teal-700 hover:underline dark:text-teal-300">Hadiah {{ $gift->code }}</a>@else<span class="mt-1 block text-xs font-bold text-teal-700 dark:text-teal-300">Hadiah {{ $gift->code }}</span>@endif @endforeach</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-extrabold text-rose-700 dark:text-rose-300">- Rp {{ number_format((float) $expense->amount, 2, ',', '.') }}</td>
                                @if ($showActions)
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    @if ($canEdit)
                                    <button type="button" data-update-url="{{ route('pengeluaran.transaksi.update', $expense->id) }}"
                                        data-account="{{ $expense->opening_balance_id }}" data-type="{{ $expense->expense_type_id }}"
                                        data-date="{{ $expense->transaction_date->format('Y-m-d') }}" data-amount="{{ $expense->amount }}"
                                        data-description="{{ $expense->description }}" @click="openEdit($el.dataset)"
                                        class="rounded-lg px-2 py-1.5 text-xs font-bold text-teal-700 hover:bg-teal-100 dark:text-teal-300 dark:hover:bg-teal-900/30">Edit</button>
                                    @endif
                                    @if ($canDelete)
                                    <button type="button" data-delete-url="{{ route('pengeluaran.transaksi.destroy', $expense->id) }}" @click="openDelete($el.dataset.deleteUrl)"
                                        class="rounded-lg px-2 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">Hapus</button>
                                    @endif
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showActions ? 6 : 5 }}" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada pengeluaran yang cocok dengan filter. Coba ubah pencarian atau catat pengeluaran baru.</td></tr>
                        @endforelse
                    </x-slot:body>
                </x-data-grid>
            </div>

            <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editOpen = false">
                <div role="dialog" aria-modal="true" aria-label="Edit pengeluaran" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                    <div class="flex items-start justify-between"><div><h2 class="text-lg font-bold text-[var(--mw-ink)]">Edit pengeluaran</h2><p class="mt-1 text-sm text-[var(--mw-muted)]">Perbarui detail transaksi.</p></div><button type="button" @click="editOpen = false" aria-label="Tutup" class="text-[var(--mw-muted)]">✕</button></div>
                    <form :action="edit.updateUrl" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <div><label class="{{ $labelClass }}">Akun</label><select name="opening_balance_id" x-model="edit.account" required class="{{ $fieldClass }}">@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></div>
                        <div><label class="{{ $labelClass }}">Jenis</label><select name="expense_type_id" x-model="edit.type" required class="{{ $fieldClass }}">@foreach ($expenseTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></div>
                        <div><label class="{{ $labelClass }}">Tanggal</label><input type="date" name="transaction_date" x-model="edit.date" required class="{{ $fieldClass }}"></div>
                        <div><label class="{{ $labelClass }}">Nominal (Rp)</label><input type="text" inputmode="decimal" x-model="edit.amount" @input="edit.amount = formatAmount($event.target.value)" required class="{{ $fieldClass }}"><input type="hidden" name="formatted_amount" :value="edit.amount"></div>
                        <div class="sm:col-span-2"><label class="{{ $labelClass }}">Catatan</label><textarea name="description" x-model="edit.description" rows="3" class="{{ $fieldClass }}"></textarea></div>
                        <div class="sm:col-span-2 flex justify-end gap-2 border-t border-[var(--mw-line)] pt-4"><button type="button" @click="editOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan perubahan</button></div>
                    </form>
                </div>
            </div>
            <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="deleteOpen = false">
                <div role="dialog" aria-modal="true" aria-label="Hapus pengeluaran" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Hapus transaksi?</h2>
                    <p class="mt-2 text-sm leading-6 text-[var(--mw-muted)]">Transaksi akan dihapus dari riwayat dan saldo akun akan dihitung ulang.</p>
                    <form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')
                        <button type="button" @click="deleteOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button>
                        <button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">Hapus transaksi</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <script>
        function expensePage() {
            return {
                amountInput: @js(old('formatted_amount', '')),
                editOpen: false,
                deleteOpen: false,
                deleteUrl: '',
                edit: {},
                formatAmount(raw) {
                    const cleaned = String(raw ?? '').replace(/[^\d,]/g, '');
                    if (!cleaned) return '';
                    const comma = cleaned.indexOf(',');
                    const whole = (comma < 0 ? cleaned : cleaned.slice(0, comma)).replace(/^0+(?=\d)/, '');
                    const grouped = (whole || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    return comma < 0 ? grouped : grouped + ',' + cleaned.slice(comma + 1).replace(/,/g, '').slice(0, 2);
                },
                openEdit(data) {
                    this.edit = {
                        updateUrl: data.updateUrl,
                        account: data.account,
                        type: data.type,
                        date: data.date,
                        amount: new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(data.amount || 0)),
                        description: data.description || '',
                    };
                    this.editOpen = true;
                },
                openDelete(url) { this.deleteUrl = url; this.deleteOpen = true; },
            };
        }
    </script>
</x-app-layout>
