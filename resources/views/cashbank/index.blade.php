<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows('cashbank.store') ?? false;
        $canEdit = $access?->allows('cashbank.update') ?? false;
        $canDelete = $access?->allows('cashbank.destroy') ?? false;
        $canViewUsers = $access?->allows('users.index') ?? false;
        $canCreateUsers = $access?->allows('users.create') ?? false;
        $canViewOpeningBalance = $access?->allows('saldo.awal.index') ?? false;
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $columns = [
            ['key' => 'bank', 'label' => 'Nama bank / tunai', 'type' => 'text'],
            ['key' => 'number', 'label' => 'Nomor rekening / ID', 'type' => 'text'],
            ['key' => 'owner', 'label' => 'Pemilik', 'type' => 'text'],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'text'],
        ];
        $categories = ['Bank', 'E-Wallet', 'Tunai', 'Lainnya'];
    @endphp
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="bankPage()">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Data master · Langkah 2</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Master Bank</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Setiap bank, dompet digital, atau kas tunai dimiliki oleh satu akun pengguna yang sudah terdaftar.</p>

        <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
            @if ($canViewUsers)<a href="{{ route('users.index') }}" class="rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 font-semibold text-[var(--mw-ink)] hover:border-teal-400">1. User Account</a><span aria-hidden="true" class="text-[var(--mw-muted)]">→</span>@endif
            <span class="rounded-xl bg-teal-600 px-4 py-2.5 font-bold text-white">2. Master Bank</span>
            @if ($canViewOpeningBalance)<span aria-hidden="true" class="text-[var(--mw-muted)]">→</span><a href="{{ route('saldo.awal.index') }}" class="rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 font-semibold text-[var(--mw-ink)] hover:border-teal-400">3. Saldo Awal</a>@endif
            @if ($selectedUser)<span class="text-[var(--mw-muted)]">Pemilik terpilih: <strong class="text-[var(--mw-ink)]">{{ $selectedUser->name }}</strong></span>@endif
        </div>

        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200"><strong>Periksa kembali data berikut:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        @if ($canCreate)
            <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-[var(--mw-ink)]">Tambah master bank</h2><p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih akun pengguna pemilik sebelum menyimpan.</p></div>@if ($canCreateUsers)<a href="{{ route('users.create') }}" class="text-sm font-bold text-teal-700 hover:underline dark:text-teal-300">+ Daftarkan pengguna</a>@endif</div>
                <form method="POST" action="{{ route('cashbank.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@csrf
                    <div><label for="bank_owner" class="{{ $labelClass }}">Pemilik akun pengguna *</label><select id="bank_owner" name="user_id" required class="{{ $fieldClass }}"><option value="">Pilih pengguna terdaftar</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(old('user_id', $selectedUser?->id) == $user->id)>{{ $user->name }} · {{ $user->email }}</option>@endforeach</select></div>
                    <div><label for="bank_name" class="{{ $labelClass }}">Nama bank / tunai *</label><input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="Contoh: Bank BCA" maxlength="255" required class="{{ $fieldClass }}"></div>
                    <div><label for="bank_id" class="{{ $labelClass }}">Nomor rekening / ID</label><input id="bank_id" type="text" name="bank_id" value="{{ old('bank_id') }}" placeholder="Opsional untuk kas tunai" maxlength="50" class="{{ $fieldClass }}"></div>
                    <div><label for="category" class="{{ $labelClass }}">Kategori *</label><select id="category" name="category" required class="{{ $fieldClass }}">@foreach ($categories as $category)<option value="{{ $category }}" @selected(old('category', 'Bank') === $category)>{{ $category }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2 lg:col-span-4 flex justify-end border-t border-[var(--mw-line)] pt-4"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan master bank</button></div>
                </form>
            </section>
        @endif

        <div class="mt-6">
            <x-data-grid id="bank-grid" :rows="$cashbank" :action="route('cashbank.index')" :grid-columns="$columns" title="Daftar master bank" description="Cari dan lihat pemilik setiap akun bank atau kas." search-placeholder="Cari bank, nomor rekening, atau pemilik...">
                <x-slot:filters>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Pemilik<select name="owner" class="{{ $fieldClass }}"><option value="">Semua pengguna</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(request('owner', $selectedUser?->id) == $user->id)>{{ $user->name }} · {{ $user->email }}</option>@endforeach</select></label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Kategori<select name="category" class="{{ $fieldClass }}"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan<select name="sort" class="{{ $fieldClass }}"><option value="name" @selected(request('sort', 'name') === 'name')>Nama A–Z</option><option value="newest" @selected(request('sort') === 'newest')>Terbaru</option></select></label>
                </x-slot:filters>
                <x-slot:head><tr><x-data-grid.heading label="Bank / tunai" field="bank" /><x-data-grid.heading label="Nomor rekening / ID" field="number" /><x-data-grid.heading label="Pemilik" field="owner" /><x-data-grid.heading label="Kategori" field="category" />@if ($canEdit || $canDelete)<x-data-grid.heading label="Aksi" align="right" />@endif</tr></x-slot:head>
                <x-slot:body>
                    @forelse ($cashbank as $item)
                        <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15"><td class="whitespace-nowrap px-4 py-4 font-semibold">{{ $item->bank_name }}</td><td class="px-4 py-4 text-[var(--mw-muted)]">{{ $item->bank_id ?: '—' }}</td><td class="px-4 py-4"><span class="font-semibold">{{ $item->user?->name ?? 'Pengguna tidak ditemukan' }}</span>@if($item->user)<span class="block text-xs text-[var(--mw-muted)]">{{ $item->user->email }}</span>@endif</td><td class="px-4 py-4">{{ $item->category }}</td>
                            @if ($canEdit || $canDelete)<td class="whitespace-nowrap px-4 py-4 text-right">
                                @if ($canEdit)<button type="button" data-url="{{ route('cashbank.update', $item) }}" data-name="{{ $item->bank_name }}" data-number="{{ $item->bank_id }}" data-owner="{{ $item->user_id }}" data-category="{{ $item->category }}" data-locked="{{ $item->openingbalance_exists || $item->incomes_exists || $item->expenses_exists || $item->receivables_exists || $item->payables_exists ? '1' : '0' }}" @click="openEdit($el.dataset)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-teal-700 hover:bg-teal-100">Edit</button>@endif
                                @if ($canDelete)<button type="button" data-url="{{ route('cashbank.destroy', $item) }}" @click="openDelete($el.dataset.url)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button>@endif
                            </td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit || $canDelete ? 5 : 4 }}" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada master bank yang cocok dengan filter.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>

        @if ($canEdit)
            <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editOpen = false"><div role="dialog" aria-modal="true" aria-label="Edit master bank" class="w-full max-w-lg rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl"><h2 class="text-lg font-bold text-[var(--mw-ink)]">Edit master bank</h2><form :action="edit.url" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
                <div class="sm:col-span-2"><label class="{{ $labelClass }}">Pemilik akun pengguna</label><select name="user_id" x-model="edit.owner" :disabled="edit.locked" required class="{{ $fieldClass }}">@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>@endforeach</select><input type="hidden" name="user_id" :value="edit.owner" :disabled="!edit.locked"><p x-show="edit.locked" class="mt-1 text-xs text-[var(--mw-muted)]">Pemilik terkunci karena bank sudah digunakan pada saldo awal atau transaksi.</p></div>
                <div><label class="{{ $labelClass }}">Nama bank / tunai</label><input type="text" name="bank_name" x-model="edit.name" maxlength="255" required class="{{ $fieldClass }}"></div>
                <div><label class="{{ $labelClass }}">Nomor rekening / ID</label><input type="text" name="bank_id" x-model="edit.number" maxlength="50" class="{{ $fieldClass }}"></div>
                <div class="sm:col-span-2"><label class="{{ $labelClass }}">Kategori</label><select name="category" x-model="edit.category" required class="{{ $fieldClass }}">@foreach($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></div>
                <div class="sm:col-span-2 flex justify-end gap-2 border-t border-[var(--mw-line)] pt-4"><button type="button" @click="editOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold">Batal</button><button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white">Simpan perubahan</button></div></form></div></div>
        @endif
        @if ($canDelete)
            <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="deleteOpen = false"><div role="dialog" aria-modal="true" aria-label="Hapus master bank" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl"><h2 class="text-lg font-bold text-[var(--mw-ink)]">Hapus master bank?</h2><p class="mt-2 text-sm text-[var(--mw-muted)]">Bank yang sudah digunakan pada saldo awal atau transaksi tidak dapat dihapus.</p><form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')<button type="button" @click="deleteOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold">Batal</button><button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white">Hapus</button></form></div></div>
        @endif
    </div>
    <script>
        function bankPage() { return { editOpen: false, deleteOpen: false, deleteUrl: '', edit: {}, openEdit(data) { this.edit = { url: data.url, name: data.name, number: data.number, owner: data.owner, category: data.category, locked: data.locked === '1' }; this.editOpen = true; }, openDelete(url) { this.deleteUrl = url; this.deleteOpen = true; } }; }
    </script>
</x-app-layout>
