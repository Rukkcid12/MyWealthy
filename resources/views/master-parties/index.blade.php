<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows($routeName.'.store') ?? false;
        $canEdit = $access?->allows($routeName.'.update') ?? false;
        $canDelete = $access?->allows($routeName.'.destroy') ?? false;
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
        $labelClass = 'block text-sm font-semibold text-[var(--mw-ink)]';
        $columns = [
            ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
            ['key' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
            ['key' => 'email', 'label' => 'Email', 'type' => 'text'],
            ['key' => 'relation', 'label' => 'Relasi', 'type' => 'text'],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="partyPage()">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Master Data</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">{{ $title }}</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">{{ $description }}</p>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($canCreate)
            <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Tambah {{ strtolower($title) }}</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">Nama wajib diisi. Kontak dan relasi dapat dilengkapi kemudian.</p>
                <form method="POST" action="{{ route($routeName.'.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div><label for="party_name" class="{{ $labelClass }}">Nama *</label><input id="party_name" name="name" type="text" value="{{ old('name') }}" maxlength="191" required class="{{ $fieldClass }}"></div>
                    <div><label for="party_phone" class="{{ $labelClass }}">Nomor telepon</label><input id="party_phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="50" placeholder="Contoh: 08123456789" class="{{ $fieldClass }}"></div>
                    <div><label for="party_email" class="{{ $labelClass }}">Email</label><input id="party_email" name="email" type="email" value="{{ old('email') }}" maxlength="191" class="{{ $fieldClass }}"></div>
                    <div><label for="party_relation" class="{{ $labelClass }}">Relasi</label><input id="party_relation" name="relation" type="text" value="{{ old('relation') }}" maxlength="191" placeholder="Teman, keluarga, rekan" class="{{ $fieldClass }}"></div>
                    <div class="sm:col-span-2 lg:col-span-4"><label for="party_notes" class="{{ $labelClass }}">Catatan</label><textarea id="party_notes" name="notes" rows="2" maxlength="191" class="{{ $fieldClass }}">{{ old('notes') }}</textarea></div>
                    <div class="sm:col-span-2 lg:col-span-4 flex justify-end border-t border-[var(--mw-line)] pt-4"><button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan {{ strtolower($title) }}</button></div>
                </form>
            </section>
        @endif

        <div class="mt-6">
            <x-data-grid id="party-grid" :rows="$rows" :action="route($routeName.'.index')" :grid-columns="$columns" :title="'Daftar '.$title" description="Cari berdasarkan nama atau kontak, lalu saring per kolom." search-placeholder="Cari nama, telepon, email, atau relasi...">
                <x-slot:filters>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Peran
                        <select name="role" class="{{ $fieldClass }}">
                            <option value="">Semua peran</option>
                            <option value="debtor" @selected(request('role') === 'debtor')>Debitur</option>
                            <option value="creditor" @selected(request('role') === 'creditor')>Kreditur</option>
                            <option value="gift_giver" @selected(request('role') === 'gift_giver')>Pemberi hadiah</option>
                            <option value="gift_receiver" @selected(request('role') === 'gift_receiver')>Penerima hadiah</option>
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Urutkan
                        <select name="sort" class="{{ $fieldClass }}">
                            <option value="name" @selected(request('sort', 'name') === 'name')>Nama A–Z</option>
                            <option value="newest" @selected(request('sort') === 'newest')>Terbaru</option>
                        </select>
                    </label>
                </x-slot:filters>
                <x-slot:head><tr><x-data-grid.heading label="Nama" field="name" /><x-data-grid.heading label="Telepon" field="phone" /><x-data-grid.heading label="Email" field="email" /><x-data-grid.heading label="Relasi" field="relation" /><x-data-grid.heading label="Riwayat peran" />@if ($canEdit || $canDelete)<x-data-grid.heading label="Aksi" align="right" />@endif</tr></x-slot:head>
                <x-slot:body>
                    @forelse ($rows as $item)
                        <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                            <td class="whitespace-nowrap px-4 py-4 font-semibold"><a href="{{ route('people.show', $item) }}" class="text-teal-700 hover:underline dark:text-teal-300">{{ $item->name }}</a>@if ($item->notes)<span class="mt-1 block max-w-xs truncate text-xs font-normal text-[var(--mw-muted)]" title="{{ $item->notes }}">{{ $item->notes }}</span>@endif</td>
                            <td class="px-4 py-4 text-[var(--mw-muted)]">{{ $item->phone ?: '—' }}</td>
                            <td class="px-4 py-4 text-[var(--mw-muted)]">{{ $item->email ?: '—' }}</td>
                            <td class="px-4 py-4 text-[var(--mw-muted)]">{{ $item->relation ?: '—' }}</td>
                            <td class="px-4 py-4 text-xs font-semibold text-[var(--mw-muted)]">
                                @if ($item->receivables_exists) <span class="mr-1 inline-block rounded-full bg-sky-100 px-2 py-1 text-sky-800">Debitur</span> @endif
                                @if ($item->payables_exists) <span class="mr-1 inline-block rounded-full bg-amber-100 px-2 py-1 text-amber-800">Kreditur</span> @endif
                                @if ($item->received_gifts_exists) <span class="mr-1 inline-block rounded-full bg-rose-100 px-2 py-1 text-rose-800">Pemberi hadiah</span> @endif
                                @if ($item->given_gifts_exists) <span class="mr-1 inline-block rounded-full bg-violet-100 px-2 py-1 text-violet-800">Penerima hadiah</span> @endif
                                @unless ($item->receivables_exists || $item->payables_exists || $item->received_gifts_exists || $item->given_gifts_exists) Belum ada @endunless
                            </td>
                            @if ($canEdit || $canDelete)
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    @if ($canEdit)<button type="button" data-url="{{ route($routeName.'.update', $item) }}" data-name="{{ $item->name }}" data-phone="{{ $item->phone }}" data-email="{{ $item->email }}" data-relation="{{ $item->relation }}" data-notes="{{ $item->notes }}" @click="openEdit($el.dataset)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-teal-700 hover:bg-teal-100">Edit</button>@endif
                                    @if ($canDelete)<button type="button" data-url="{{ route($routeName.'.destroy', $item) }}" @click="openDelete($el.dataset.url)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button>@endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit || $canDelete ? 6 : 5 }}" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada {{ strtolower($title) }} yang cocok dengan filter.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>

        @if ($canEdit)
            <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editOpen = false">
                <div role="dialog" aria-modal="true" aria-label="Edit {{ strtolower($title) }}" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Edit {{ strtolower($title) }}</h2>
                    <form :action="edit.url" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <div class="sm:col-span-2"><label class="{{ $labelClass }}">Nama *</label><input name="name" type="text" x-model="edit.name" maxlength="191" required class="{{ $fieldClass }}"></div>
                        <div><label class="{{ $labelClass }}">Nomor telepon</label><input name="phone" type="tel" x-model="edit.phone" maxlength="50" class="{{ $fieldClass }}"></div>
                        <div><label class="{{ $labelClass }}">Email</label><input name="email" type="email" x-model="edit.email" maxlength="191" class="{{ $fieldClass }}"></div>
                        <div class="sm:col-span-2"><label class="{{ $labelClass }}">Relasi</label><input name="relation" type="text" x-model="edit.relation" maxlength="191" class="{{ $fieldClass }}"></div>
                        <div class="sm:col-span-2"><label class="{{ $labelClass }}">Catatan</label><textarea name="notes" rows="2" x-model="edit.notes" maxlength="191" class="{{ $fieldClass }}"></textarea></div>
                        <div class="sm:col-span-2 flex justify-end gap-2 border-t border-[var(--mw-line)] pt-4"><button type="button" @click="editOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white">Simpan perubahan</button></div>
                    </form>
                </div>
            </div>
        @endif
        @if ($canDelete)
            <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="deleteOpen = false">
                <div role="dialog" aria-modal="true" aria-label="Hapus {{ strtolower($title) }}" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Hapus {{ strtolower($title) }}?</h2>
                    <p class="mt-2 text-sm text-[var(--mw-muted)]">Kontak yang sudah digunakan pada transaksi utang, piutang, atau hadiah tidak dapat dihapus.</p>
                    <form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')<button type="button" @click="deleteOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white">Hapus</button></form>
                </div>
            </div>
        @endif
    </div>
    <script>
        function partyPage() {
            return {
                editOpen: false, deleteOpen: false, edit: {}, deleteUrl: '',
                openEdit(data) { this.edit = { url: data.url, name: data.name, phone: data.phone, email: data.email, relation: data.relation, notes: data.notes }; this.editOpen = true; },
                openDelete(url) { this.deleteUrl = url; this.deleteOpen = true; }
            };
        }
    </script>
</x-app-layout>
