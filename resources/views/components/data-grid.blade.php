@props([
    'rows',
    'action',
    'title' => 'Daftar data',
    'description' => null,
    'searchPlaceholder' => 'Cari data...',
    'resetUrl' => null,
    'gridColumns' => [],
])
@php
    $requestedPageSize = request('per_page', 50);
    $selectedPageSize = is_scalar($requestedPageSize) && in_array((int) $requestedPageSize, [10, 25, 50], true)
        ? (int) $requestedPageSize : 50;
@endphp

@once
    <script src="{{ asset('js/grid-filter.js') }}"></script>
@endonce

<section {{ $attributes->class(['overflow-hidden rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] shadow-sm']) }}
    data-grid-columns="{{ json_encode($gridColumns, JSON_UNESCAPED_UNICODE) }}"
    data-grid-state="{{ is_string(request('grid_filters')) ? request('grid_filters') : '' }}"
    x-data="gridFilter($el)">
    <div class="border-b border-[var(--mw-line)] px-5 py-5 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-[var(--mw-ink)]">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">{{ $description }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-[var(--mw-muted)]">{{ number_format($rows->total(), 0, ',', '.') }} data</span>
                @if ($gridColumns !== [])
                    <button type="button" @click="showColumnFilters = !showColumnFilters" :aria-pressed="showColumnFilters"
                        class="rounded-lg border border-[var(--mw-line)] px-3 py-2 text-xs font-semibold text-[var(--mw-ink)] hover:border-teal-400 hover:text-teal-700">
                        Ikon kolom <span x-text="showColumnFilters ? 'aktif' : 'nonaktif'"></span>
                    </button>
                    <button type="button" @click="open()"
                        class="rounded-lg border border-teal-200 bg-teal-50 px-3 py-2 text-xs font-bold text-teal-800 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-200">
                        Filter kolom <span x-show="activeCount" x-text="activeCount" class="ml-1 rounded-full bg-teal-600 px-1.5 py-0.5 text-white"></span>
                    </button>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ $action }}" class="mt-5 space-y-3" role="search" x-ref="gridForm">
            {{ $hidden ?? '' }}
            @if ($gridColumns !== [])
                <input type="hidden" name="grid_filters" x-ref="gridFilters" value="{{ is_string(request('grid_filters')) ? request('grid_filters') : '' }}">
            @endif
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-[220px] flex-1">
                    <label for="{{ $attributes->get('id', 'data-grid') }}-q" class="mb-1.5 block text-xs font-semibold text-[var(--mw-muted)]">Pencarian</label>
                    <input id="{{ $attributes->get('id', 'data-grid') }}-q" name="q" type="search" value="{{ is_string(request('q')) ? request('q') : '' }}"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] placeholder:text-[var(--mw-muted)] focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div class="w-28">
                    <label for="{{ $attributes->get('id', 'data-grid') }}-size" class="mb-1.5 block text-xs font-semibold text-[var(--mw-muted)]">Per halaman</label>
                    <select id="{{ $attributes->get('id', 'data-grid') }}-size" name="per_page"
                        class="w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}" @selected($selectedPageSize === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @isset($filters)
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">{{ $filters }}</div>
            @endisset
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal-700">Terapkan filter</button>
                <a href="{{ $resetUrl ?? $action }}" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-[var(--mw-muted)] hover:bg-teal-50 hover:text-teal-700 dark:hover:bg-teal-900/30">Reset</a>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[var(--mw-line)] text-sm">
            <thead class="bg-teal-50/60 text-left text-xs font-bold uppercase tracking-wider text-[var(--mw-muted)] dark:bg-teal-900/20">
                {{ $head }}
            </thead>
            <tbody class="divide-y divide-[var(--mw-line)] text-[var(--mw-ink)]">
                {{ $body }}
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--mw-line)] px-5 py-4 text-sm text-[var(--mw-muted)] sm:px-6">
        <span>
            @if ($rows->total())
                Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ number_format($rows->total(), 0, ',', '.') }}
            @else
                Tidak ada data yang cocok.
            @endif
        </span>
        @if ($rows->hasPages())
            {{ $rows->onEachSide(1)->links() }}
        @endif
    </div>

    @if ($gridColumns !== [])
        <div x-show="modalOpen" x-cloak @keydown.escape.window="modalOpen = false"
            class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/55 p-4" @click.self="modalOpen = false">
            <div role="dialog" aria-modal="true" aria-label="Filter kolom" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-2xl sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-teal-600">Grid filter</p>
                        <h3 class="mt-1 text-xl font-bold text-[var(--mw-ink)]">Filter data</h3>
                        <p class="mt-1 text-sm text-[var(--mw-muted)]">Gabungkan hingga delapan kondisi pada kolom tabel.</p>
                    </div>
                    <button type="button" @click="modalOpen = false" aria-label="Tutup filter" class="rounded-lg p-2 text-[var(--mw-muted)] hover:bg-teal-50 dark:hover:bg-teal-900/30">✕</button>
                </div>

                <fieldset class="mt-5 flex flex-wrap gap-4 border-b border-[var(--mw-line)] pb-5 text-sm text-[var(--mw-ink)]">
                    <legend class="mb-2 text-xs font-bold text-[var(--mw-muted)]">Kondisi filter</legend>
                    <label class="flex items-center gap-2"><input type="radio" x-model="mode" value="all" class="text-teal-600 focus:ring-teal-500"> Semua kondisi terpenuhi</label>
                    <label class="flex items-center gap-2"><input type="radio" x-model="mode" value="any" class="text-teal-600 focus:ring-teal-500"> Salah satu kondisi terpenuhi</label>
                </fieldset>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Kolom
                        <select x-model="field" @change="changeField()" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                            <template x-for="column in columns" :key="column.key"><option :value="column.key" x-text="column.label"></option></template>
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Operator
                        <select x-model="operator" class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                            <template x-for="item in operators" :key="item.key"><option :value="item.key" x-text="item.label"></option></template>
                        </select>
                    </label>
                    <label x-show="needsValue" class="text-xs font-semibold text-[var(--mw-muted)]">Nilai
                        <input :type="selectedColumn?.type === 'date' ? 'date' : selectedColumn?.type === 'number' ? 'number' : 'text'"
                            :step="selectedColumn?.type === 'number' ? '0.01' : undefined" x-model="value"
                            @keydown.enter.prevent="add()" placeholder="Masukkan nilai"
                            class="mt-1.5 w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500">
                    </label>
                </div>
                <div class="mt-3 flex justify-end"><button type="button" @click="add()" :disabled="draft.length >= 8" class="rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700 disabled:opacity-50">+ Tambahkan</button></div>

                <div class="mt-5 space-y-2 border-t border-[var(--mw-line)] pt-5">
                    <p x-show="!draft.length" class="text-sm text-[var(--mw-muted)]">Belum ada kondisi filter.</p>
                    <template x-for="(item, index) in draft" :key="index">
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-teal-50 px-3 py-2 text-sm text-teal-900 dark:bg-teal-900/25 dark:text-teal-100">
                            <span><strong x-text="columnLabel(item.field)"></strong> <span x-text="operatorLabel(item.operator)"></span> <span x-show="!['blank','not_blank'].includes(item.operator)" x-text="item.value"></span></span>
                            <button type="button" @click="draft.splice(index, 1)" :aria-label="'Hapus filter ' + columnLabel(item.field)" class="rounded-md px-2 py-1 font-bold hover:bg-teal-100 dark:hover:bg-teal-900/40">✕</button>
                        </div>
                    </template>
                </div>
                <div class="mt-6 flex flex-wrap justify-between gap-3 border-t border-[var(--mw-line)] pt-5">
                    <button type="button" @click="clear()" class="rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus semua</button>
                    <div class="flex gap-2">
                        <button type="button" @click="modalOpen = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2 text-sm font-semibold text-[var(--mw-ink)]">Batal</button>
                        <button type="button" @click="apply()" class="rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700">Terapkan filter</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
