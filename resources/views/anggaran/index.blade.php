<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canSave = $access?->allows('anggaran.store') ?? false;
        $monthName = \Carbon\Carbon::create(null, $month, 1)->translatedFormat('F');
        $localYear = \Carbon\CarbonImmutable::now('Asia/Jakarta')->year;
        $yearOptions = collect(range($localYear - 2, $localYear + 5))->push($year)->unique()->sort()->values();
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Master Data</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Anggaran</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Anggaran otomatis berasal dari rata-rata pengeluaran 12 bulan kalender sebelumnya dan ikut berubah jika transaksi lama diperbaiki. Anggaran manual tetap sesuai nilai yang Anda tetapkan.</p>

        @if (session('success'))
            <div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <strong>Periksa kembali anggaran:</strong>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Periode anggaran</h2>
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">Pilih bulan dan tahun untuk melihat atau mengubah anggaran.</p>
                </div>
                <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-700 dark:bg-teal-900/30 dark:text-teal-200">{{ $monthName }} {{ $year }}</span>
            </div>
            <form method="GET" action="{{ route('anggaran.index') }}" class="mt-5 grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,180px)_auto] sm:items-end">
                <div>
                    <label for="budget-month" class="block text-sm font-semibold text-[var(--mw-ink)]">Bulan</label>
                    <select id="budget-month" name="month" class="{{ $fieldClass }}">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}" @selected((int) $month === $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="budget-year" class="block text-sm font-semibold text-[var(--mw-ink)]">Tahun</label>
                    <select id="budget-year" name="year" class="{{ $fieldClass }}">
                        @foreach ($yearOptions as $y)
                            <option value="{{ $y }}" @selected((int) $year === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-5 py-2.5 text-sm font-bold text-[var(--mw-ink)] hover:bg-teal-50 dark:hover:bg-teal-900/20">Tampilkan</button>
            </form>
        </section>

        <section class="mt-6 overflow-hidden rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--mw-line)] p-5 sm:p-6">
                <div>
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">Anggaran {{ $monthName }} {{ $year }}</h2>
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">{{ $categories->count() }} jenis pengeluaran tersedia.</p>
                </div>
                <div class="rounded-xl bg-teal-50 px-4 py-3 text-right dark:bg-teal-900/25">
                    <span class="block text-xs font-semibold text-teal-700 dark:text-teal-200">Total anggaran bulan ini</span>
                    <strong id="preview-total" aria-live="polite" class="mt-1 block text-xl font-extrabold tabular-nums text-teal-800 dark:text-teal-100">Rp {{ number_format((float) $existing->sum('amount'), 0, ',', '.') }}</strong>
                </div>
            </div>

            @if ($categories->isEmpty())
                <div class="p-8 text-center text-sm text-[var(--mw-muted)]">Belum ada jenis pengeluaran. Tambahkan jenis pengeluaran di Master Data sebelum mengatur anggaran.</div>
            @else
                <form action="{{ route('anggaran.store') }}" method="POST" id="form-anggaran" class="p-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($categories as $cat)
                            @php
                                $label = $labelColumn ? ($cat->{$labelColumn} ?? 'Jenis #'.$cat->id) : ($cat->name ?? 'Jenis #'.$cat->id);
                                $savedBudget = $existing->get($cat->id);
                                $existingAmount = $savedBudget?->amount;
                                $prefill = $existingAmount === null ? '' : number_format((float) $existingAmount, 0, ',', '.');
                                $selectedMode = old('mode.'.$cat->id, $savedBudget?->source === 'manual' ? 'manual' : 'auto');
                            @endphp
                            <div class="budget-card rounded-xl border border-[var(--mw-line)] bg-[var(--mw-bg)]/40 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label for="budget-{{ $cat->id }}" class="text-sm font-bold text-[var(--mw-ink)]">{{ $label }}</label>
                                    @if ($existingAmount !== null)
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $savedBudget->source === 'auto' ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-200' : 'bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-200' }}">{{ $savedBudget->source === 'auto' ? 'Otomatis · 12 bulan' : 'Manual' }}</span>
                                    @endif
                                </div>
                                <label for="budget-mode-{{ $cat->id }}" class="mt-3 block text-xs font-semibold text-[var(--mw-muted)]">Cara menentukan anggaran</label>
                                <select id="budget-mode-{{ $cat->id }}" name="mode[{{ $cat->id }}]" @disabled(! $canSave) class="budget-mode mt-1 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500 disabled:opacity-70">
                                    <option value="auto" @selected($selectedMode === 'auto')>Otomatis · rata-rata 12 bulan</option>
                                    <option value="manual" @selected($selectedMode === 'manual')>Manual · tetapkan sendiri</option>
                                </select>
                                <div class="mt-3 flex">
                                    <span class="inline-flex items-center rounded-l-xl border border-r-0 border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 text-sm font-bold text-[var(--mw-muted)]">Rp</span>
                                    <input id="budget-{{ $cat->id }}" type="text" name="anggaran[{{ $cat->id }}]" value="{{ old('anggaran.'.$cat->id, $prefill) }}" inputmode="numeric" placeholder="{{ $selectedMode === 'auto' ? 'Dihitung otomatis' : '0' }}" @readonly($selectedMode === 'auto') @disabled(! $canSave) class="format-angka min-w-0 w-full rounded-r-xl border-[var(--mw-line)] bg-[var(--mw-paper)] px-3 py-2.5 text-right text-sm font-bold tabular-nums text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500 read-only:opacity-70 disabled:opacity-70">
                                </div>
                                @error('anggaran.'.$cat->id)<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    @if ($canSave)
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-[var(--mw-line)] pt-5">
                            <p class="max-w-xl text-xs text-[var(--mw-muted)]">Pilih Manual untuk menetapkan nilai, termasuk Rp 0. Pilih Otomatis untuk memakai rata-rata 12 bulan. Isian manual yang kosong akan kembali otomatis.</p>
                            <div class="flex flex-wrap gap-2">
                                <button id="btn-zeros" type="button" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-semibold text-[var(--mw-ink)] hover:bg-teal-50 dark:hover:bg-teal-900/20">Isi 0 yang kosong</button>
                                <button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Simpan anggaran</button>
                            </div>
                        </div>
                    @endif
                </form>
            @endif
        </section>
    </div>

    <script>
        (() => {
            const form = document.getElementById('form-anggaran');
            if (!form) return;
            const inputs = Array.from(form.querySelectorAll('.format-angka'));
            const total = document.getElementById('preview-total');
            const formatter = new Intl.NumberFormat('id-ID');
            const digits = value => String(value ?? '').replace(/[^\d]/g, '');
            const formatted = value => value === '' ? '' : formatter.format(Number(value));
            const modeFor = input => input.closest('.budget-card').querySelector('.budget-mode');
            const updateTotal = () => {
                total.textContent = 'Rp ' + formatter.format(inputs.reduce((sum, input) => sum + Number(digits(input.value) || 0), 0));
            };
            inputs.forEach(input => {
                input.value = formatted(digits(input.value));
                const mode = modeFor(input);
                mode.addEventListener('change', () => {
                    input.readOnly = mode.value === 'auto';
                    input.placeholder = input.readOnly ? 'Dihitung otomatis' : '0';
                    if (input.readOnly) input.value = '';
                    else { input.focus(); input.select(); }
                    updateTotal();
                });
                input.addEventListener('input', () => {
                    input.value = formatted(digits(input.value));
                    updateTotal();
                });
                input.addEventListener('focus', () => input.select());
            });
            updateTotal();
            document.getElementById('btn-zeros')?.addEventListener('click', () => {
                inputs.forEach(input => {
                    if (!digits(input.value)) {
                        modeFor(input).value = 'manual';
                        input.readOnly = false;
                        input.placeholder = '0';
                        input.value = '0';
                    }
                });
                updateTotal();
            });
        })();
    </script>
</x-app-layout>
