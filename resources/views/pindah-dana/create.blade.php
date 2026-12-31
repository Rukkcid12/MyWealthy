<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows('pindah-dana.store') ?? false;
        $canEdit = $access?->allows('pindah-dana.update') ?? false;
        $canDelete = $access?->allows('pindah-dana.destroy') ?? false;
        $tab = request('tab') === 'history' || !$canCreate ? 'history' : 'entry';
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $columns = [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
            ['key' => 'from_account', 'label' => 'Dari akun', 'type' => 'text'],
            ['key' => 'to_account', 'label' => 'Ke akun', 'type' => 'text'],
            ['key' => 'amount', 'label' => 'Jumlah', 'type' => 'number'],
            ['key' => 'description', 'label' => 'Catatan', 'type' => 'text'],
        ];
    @endphp
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="fundTransferPage()">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Antar akun</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Pindah Dana</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Pindahkan saldo antar akun dan temukan riwayatnya dengan cepat.</p>

        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <nav class="mt-8 flex gap-1 border-b border-[var(--mw-line)]" aria-label="Bagian pindah dana">
            @if ($canCreate)<a href="{{ route('pindah-dana.create', ['tab' => 'entry']) }}" @if ($tab === 'entry') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'entry' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Pindah dana baru</a>@endif
            <a href="{{ route('pindah-dana.create', ['tab' => 'history']) }}" @if ($tab === 'history') aria-current="page" @endif class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'history' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Riwayat transaksi</a>
        </nav>

        @if ($tab === 'entry')
            <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(260px,.7fr)]">
                <section class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Pindah dana baru</h2>
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih akun sumber milik Anda dan akun tujuan, lalu isi nominal dan tanggal. Akun tujuan boleh milik anggota keluarga lain.</p>
                    @if ($sourceAccounts->isEmpty())
                        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/25 dark:text-amber-200">Anda belum memiliki akun dengan saldo awal. Buat master bank dan saldo awal sebelum memindahkan dana.</p>
                    @endif
                    <form method="POST" action="{{ route('pindah-dana.store') }}" class="mt-6 grid gap-4 sm:grid-cols-2">@csrf
                        <div><label for="from_opening_balance_id" class="{{ $labelClass }}">Dari akun *</label><select id="from_opening_balance_id" name="from_opening_balance_id" required class="{{ $fieldClass }}"><option value="">Pilih akun sumber</option>@foreach ($sourceAccounts as $account)<option value="{{ $account->id }}" @selected(old('from_opening_balance_id') == $account->id)>{{ $account->dropdown_label }}</option>@endforeach</select></div>
                        <div><label for="to_opening_balance_id" class="{{ $labelClass }}">Ke akun *</label><select id="to_opening_balance_id" name="to_opening_balance_id" required class="{{ $fieldClass }}"><option value="">Pilih akun tujuan</option>@foreach ($destinationAccounts as $account)<option value="{{ $account->id }}" @selected(old('to_opening_balance_id') == $account->id)>{{ $account->dropdown_label }}</option>@endforeach</select></div>
                        <div><label for="transaction_date" class="{{ $labelClass }}">Tanggal *</label><input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="{{ $fieldClass }}"></div>
                        <div><label for="amount_display" class="{{ $labelClass }}">Jumlah (Rp) *</label><input id="amount_display" type="text" inputmode="decimal" autocomplete="off" x-model="amountInput" @input="amountInput = formatAmount($event.target.value)" placeholder="0" required class="{{ $fieldClass }}"><input type="hidden" name="amount_raw" :value="toRaw(amountInput)"><p class="mt-1.5 text-xs text-[var(--mw-muted)]">Contoh: 500.000 atau 500.000,50</p></div>
                        <div class="sm:col-span-2"><label for="description" class="{{ $labelClass }}">Catatan (opsional)</label><textarea id="description" name="description" rows="3" placeholder="Contoh: pindah ke tabungan" class="{{ $fieldClass }}">{{ old('description') }}</textarea></div>
                        <div class="sm:col-span-2 flex justify-end border-t border-[var(--mw-line)] pt-5"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700">Simpan pindah dana</button></div>
                    </form>
                </section>
                <aside class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-teal-100 text-xl text-teal-700 dark:bg-teal-900/30 dark:text-teal-300" aria-hidden="true">↔</span>
                    <h2 class="mt-4 text-base font-bold text-[var(--mw-ink)]">Saldo berpindah, total tetap</h2>
                    <p class="mt-2 text-sm leading-6 text-[var(--mw-muted)]">Saldo akun sumber berkurang dan saldo akun tujuan bertambah dengan jumlah yang sama.</p>
                    <a href="{{ route('pindah-dana.create', ['tab' => 'history']) }}" class="mt-5 inline-flex text-sm font-bold text-teal-700 hover:underline dark:text-teal-300">Lihat riwayat transaksi →</a>
                </aside>
            </div>
        @else
            <div class="mt-6">
                <x-data-grid id="transfer-history" :rows="$history" :action="route('pindah-dana.create')" :reset-url="route('pindah-dana.create', ['tab' => 'history'])" :grid-columns="$columns" title="Riwayat pindah dana" description="Cari, saring, dan kelola perpindahan saldo antar akun." search-placeholder="Cari catatan atau nama akun...">
                    <x-slot:hidden><input type="hidden" name="tab" value="history"></x-slot:hidden>
                    <x-slot:filters>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Dari akun<select name="from_account" class="{{ $fieldClass }}"><option value="">Semua akun sumber</option>@foreach ($destinationAccounts as $account)<option value="{{ $account->id }}" @selected(request('from_account') == $account->id)>{{ $account->dropdown_label }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Ke akun<select name="to_account" class="{{ $fieldClass }}"><option value="">Semua akun tujuan</option>@foreach ($destinationAccounts as $account)<option value="{{ $account->id }}" @selected(request('to_account') == $account->id)>{{ $account->dropdown_label }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Dari tanggal<input type="date" name="date_from" value="{{ is_string(request('date_from')) ? request('date_from') : '' }}" class="{{ $fieldClass }}"></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Sampai tanggal<input type="date" name="date_to" value="{{ is_string(request('date_to')) ? request('date_to') : '' }}" class="{{ $fieldClass }}"></label>
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan<select name="sort" class="{{ $fieldClass }}"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option><option value="oldest" @selected(request('sort') === 'oldest')>Terlama</option><option value="amount_high" @selected(request('sort') === 'amount_high')>Nominal terbesar</option><option value="amount_low" @selected(request('sort') === 'amount_low')>Nominal terkecil</option></select></label>
                    </x-slot:filters>
                    <x-slot:head><tr><x-data-grid.heading label="Tanggal" field="date" /><x-data-grid.heading label="Dari akun" field="from_account" /><x-data-grid.heading label="Ke akun" field="to_account" /><x-data-grid.heading label="Catatan" field="description" /><x-data-grid.heading label="Jumlah" field="amount" align="right" />@if ($canEdit || $canDelete)<x-data-grid.heading label="Aksi" align="right" />@endif</tr></x-slot:head>
                    <x-slot:body>
                        @forelse ($history as $row)
                            <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                                <td class="whitespace-nowrap px-4 py-4 font-medium">{{ $row->transaction_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row->fromAccount?->user?->name ? '['.$row->fromAccount->user->name.'] ' : '' }}{{ $row->fromAccount?->name ?? 'Akun dihapus' }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row->toAccount?->user?->name ? '['.$row->toAccount->user->name.'] ' : '' }}{{ $row->toAccount?->name ?? 'Akun dihapus' }}</td>
                                <td class="max-w-[280px] truncate px-4 py-4 text-[var(--mw-muted)]" title="{{ $row->description }}">{{ $row->description ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-extrabold text-teal-700 dark:text-teal-300">Rp {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                                @if ($canEdit || $canDelete)
                                    <td class="whitespace-nowrap px-4 py-4 text-right">
                                        @if ((string) $row->user_id === (string) auth()->id() && (string) $row->fromAccount?->user_id === (string) auth()->id())
                                            @if ($canEdit)<button type="button" data-update-url="{{ route('pindah-dana.update', $row->id) }}" data-from-account="{{ $row->from_opening_balance_id }}" data-to-account="{{ $row->to_opening_balance_id }}" data-date="{{ $row->transaction_date->format('Y-m-d') }}" data-amount="{{ $row->amount }}" data-description="{{ $row->description }}" @click="openEdit($el.dataset)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-teal-700 hover:bg-teal-100 dark:text-teal-300">Edit</button>@endif
                                            @if ($canDelete)<button type="button" data-delete-url="{{ route('pindah-dana.destroy', $row->id) }}" @click="openDelete($el.dataset.deleteUrl)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50 dark:text-red-400">Hapus</button>@endif
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canEdit || $canDelete ? 6 : 5 }}" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada pindah dana yang cocok dengan filter.</td></tr>
                        @endforelse
                    </x-slot:body>
                </x-data-grid>
            </div>
            @if ($canEdit)
                <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editOpen = false">
                    <div role="dialog" aria-modal="true" aria-label="Edit pindah dana" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                        <h2 class="text-lg font-bold text-[var(--mw-ink)]">Edit pindah dana</h2>
                        <form :action="edit.updateUrl" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
                            <div><label class="{{ $labelClass }}">Dari akun</label><select name="from_opening_balance_id" x-model="edit.fromAccount" required class="{{ $fieldClass }}">@foreach ($sourceAccounts as $account)<option value="{{ $account->id }}">{{ $account->dropdown_label }}</option>@endforeach</select></div>
                            <div><label class="{{ $labelClass }}">Ke akun</label><select name="to_opening_balance_id" x-model="edit.toAccount" required class="{{ $fieldClass }}">@foreach ($destinationAccounts as $account)<option value="{{ $account->id }}">{{ $account->dropdown_label }}</option>@endforeach</select></div>
                            <div><label class="{{ $labelClass }}">Tanggal</label><input type="date" name="transaction_date" x-model="edit.date" required class="{{ $fieldClass }}"></div>
                            <div><label class="{{ $labelClass }}">Jumlah (Rp)</label><input type="text" inputmode="decimal" x-model="edit.amount" @input="edit.amount = formatAmount($event.target.value)" required class="{{ $fieldClass }}"><input type="hidden" name="amount_raw" :value="toRaw(edit.amount)"></div>
                            <div class="sm:col-span-2"><label class="{{ $labelClass }}">Catatan</label><textarea name="description" x-model="edit.description" rows="3" class="{{ $fieldClass }}"></textarea></div>
                            <div class="sm:col-span-2 flex justify-end gap-2 border-t border-[var(--mw-line)] pt-4"><button type="button" @click="editOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white">Simpan perubahan</button></div>
                        </form>
                    </div>
                </div>
            @endif
            @if ($canDelete)
                <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="deleteOpen = false">
                    <div role="dialog" aria-modal="true" aria-label="Hapus pindah dana" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl"><h2 class="text-lg font-bold text-[var(--mw-ink)]">Hapus transaksi?</h2><p class="mt-2 text-sm text-[var(--mw-muted)]">Transaksi dihapus dan saldo kedua akun dihitung ulang.</p><form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')<button type="button" @click="deleteOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold">Batal</button><button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white">Hapus transaksi</button></form></div>
                </div>
            @endif
        @endif
    </div>
    <script>
        function fundTransferPage() {
            return {
                amountInput: @js(old('amount_raw') ? number_format((float) old('amount_raw'), 2, ',', '.') : ''),
                editOpen: false, deleteOpen: false, deleteUrl: '', edit: {},
                formatAmount(raw) {
                    const cleaned = String(raw ?? '').replace(/[^\d,]/g, '');
                    if (!cleaned) return '';
                    const comma = cleaned.indexOf(',');
                    const whole = (comma < 0 ? cleaned : cleaned.slice(0, comma)).replace(/^0+(?=\d)/, '');
                    const grouped = (whole || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    return comma < 0 ? grouped : grouped + ',' + cleaned.slice(comma + 1).replace(/,/g, '').slice(0, 2);
                },
                toRaw(formatted) { return String(formatted ?? '').replace(/\./g, '').replace(',', '.'); },
                openEdit(data) {
                    this.edit = { updateUrl: data.updateUrl, fromAccount: data.fromAccount, toAccount: data.toAccount, date: data.date, amount: new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(data.amount || 0)), description: data.description || '' };
                    this.editOpen = true;
                },
                openDelete(url) { this.deleteUrl = url; this.deleteOpen = true; },
            };
        }
    </script>
</x-app-layout>
