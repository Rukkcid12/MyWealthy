<x-app-layout>
    @php
        $menuAccess = request()->attributes->get('menuAccess');
        $canCreate = $menuAccess?->allows('pengeluaran.jenis.store') ?? false;
        $canEdit = $menuAccess?->allows('pengeluaran.jenis.update') ?? false;
        $canDelete = $menuAccess?->allows('pengeluaran.jenis.destroy') ?? false;
        $canViewTransactions = $menuAccess?->allows('pengeluaran.transaksi.index') ?? false;
        $showActions = $canEdit || $canDelete;
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] placeholder:text-[var(--mw-muted)] focus:border-teal-500 focus:ring-teal-500';
        $filterColumns = [
            ['key' => 'name', 'label' => 'Nama jenis', 'type' => 'text'],
            ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'text'],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8" x-data="expenseTypesPage()">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Pengaturan pengeluaran</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Jenis pengeluaran</h1>
                <p class="mt-2 text-sm text-[var(--mw-muted)]">Kelompokkan uang keluar agar laporan lebih mudah dipahami.</p>
            </div>
            @if ($canViewTransactions)
                <a href="{{ route('pengeluaran.transaksi.index') }}" class="rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)] hover:border-teal-300 hover:text-teal-700">← Kembali ke pengeluaran</a>
            @endif
        </div>

        @if (session('success') || session('status'))
            <div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('success') ?? session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">{{ $errors->first() }}</div>
        @endif

        <div class="mt-7 grid items-start gap-5 {{ $canCreate ? 'lg:grid-cols-[minmax(260px,1fr)_minmax(0,2fr)]' : '' }}">
            @if ($canCreate)
            <section class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Tambah jenis</h2>
                <p class="mt-1 text-sm text-[var(--mw-muted)]">Contoh: Belanja, Tagihan, atau Transportasi.</p>
                <form method="POST" action="{{ route('pengeluaran.jenis.store') }}" class="mt-6 space-y-5">
                    @csrf
                    <div><label for="name" class="block text-sm font-semibold text-[var(--mw-ink)]">Nama jenis <span class="text-red-500">*</span></label><input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="150" required placeholder="Contoh: Belanja" class="{{ $fieldClass }}"></div>
                    <div><label for="description" class="block text-sm font-semibold text-[var(--mw-ink)]">Deskripsi <span class="font-normal text-[var(--mw-muted)]">(opsional)</span></label><textarea name="description" id="description" rows="3" maxlength="500" placeholder="Penjelasan singkat" class="{{ $fieldClass }}">{{ old('description') }}</textarea></div>
                    <button type="submit" class="w-full rounded-xl bg-teal-600 px-4 py-3 text-sm font-bold text-white hover:bg-teal-700">Simpan jenis</button>
                </form>
            </section>
            @endif

            <x-data-grid id="expense-types" :rows="$expenseTypes" :action="route('pengeluaran.jenis.index')" :grid-columns="$filterColumns"
                title="Daftar jenis" description="Cari dan atur kategori pengeluaran yang tersedia." search-placeholder="Cari nama atau deskripsi...">
                <x-slot:head>
                    <tr>
                        <x-data-grid.heading label="Nama jenis" field="name" />
                        <x-data-grid.heading label="Deskripsi" field="description" />
                        @if ($showActions)<x-data-grid.heading label="Aksi" align="right" />@endif
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @forelse ($expenseTypes as $type)
                        <tr class="transition hover:bg-teal-50/60 dark:hover:bg-teal-900/15">
                            <td class="px-4 py-4 font-bold">{{ $type->name }}</td>
                            <td class="max-w-[280px] truncate px-4 py-4 text-[var(--mw-muted)]" title="{{ $type->description }}">{{ $type->description ?: '—' }}</td>
                            @if ($showActions)
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                @if ($canEdit)
                                <button type="button" data-update-url="{{ route('pengeluaran.jenis.update', $type->id) }}" data-name="{{ $type->name }}" data-description="{{ $type->description }}" @click="openEdit($el.dataset)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-teal-700 hover:bg-teal-100 dark:text-teal-300 dark:hover:bg-teal-900/30">Edit</button>
                                @endif
                                @if ($canDelete)
                                <button type="button" data-delete-url="{{ route('pengeluaran.jenis.destroy', $type->id) }}" @click="openDelete($el.dataset.deleteUrl)" class="rounded-lg px-2 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">Hapus</button>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $showActions ? 3 : 2 }}" class="px-4 py-12 text-center text-sm text-[var(--mw-muted)]">Belum ada jenis yang cocok. Coba ubah pencarian atau tambah jenis baru.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>

        <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editOpen = false">
            <div role="dialog" aria-modal="true" aria-label="Edit jenis pengeluaran" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Edit jenis pengeluaran</h2>
                <form :action="edit.updateUrl" method="POST" class="mt-5 space-y-4">@csrf @method('PUT')
                    <div><label class="block text-sm font-semibold text-[var(--mw-ink)]">Nama jenis</label><input type="text" name="name" x-model="edit.name" maxlength="150" required class="{{ $fieldClass }}"></div>
                    <div><label class="block text-sm font-semibold text-[var(--mw-ink)]">Deskripsi</label><textarea name="description" x-model="edit.description" maxlength="500" rows="3" class="{{ $fieldClass }}"></textarea></div>
                    <div class="flex justify-end gap-2 border-t border-[var(--mw-line)] pt-4"><button type="button" @click="editOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan perubahan</button></div>
                </form>
            </div>
        </div>
        <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-4" @click.self="deleteOpen = false">
            <div role="dialog" aria-modal="true" aria-label="Hapus jenis pengeluaran" class="w-full max-w-md rounded-2xl bg-[var(--mw-paper)] p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">Hapus jenis pengeluaran?</h2>
                <p class="mt-2 text-sm leading-6 text-[var(--mw-muted)]">Jenis yang sudah dipakai transaksi tidak dapat dihapus.</p>
                <form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')
                    <button type="button" @click="deleteOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)]">Batal</button><button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">Hapus jenis</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function expenseTypesPage() {
            return {
                editOpen: false,
                deleteOpen: false,
                deleteUrl: '',
                edit: {},
                openEdit(data) { this.edit = { updateUrl: data.updateUrl, name: data.name, description: data.description || '' }; this.editOpen = true; },
                openDelete(url) { this.deleteUrl = url; this.deleteOpen = true; },
            };
        }
    </script>
</x-app-layout>
