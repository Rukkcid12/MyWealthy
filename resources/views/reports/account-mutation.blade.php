<x-app-layout>
    @php $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500'; @endphp
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Laporan bank</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--mw-ink)] sm:text-3xl">Mutasi bank</h1>
                <p class="mt-2 text-sm text-[var(--mw-muted)]">Seluruh pergerakan akun berasal dari jurnal bank, termasuk saldo awal, penyesuaian, transfer, utang, dan piutang.</p>
            </div>
            @if ($accounts->isNotEmpty() && (request()->attributes->get('menuAccess')?->allows('reports.account-mutation.export') ?? false))
                <a href="{{ route('reports.account-mutation.export', request()->query()) }}" class="inline-flex items-center rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 text-sm font-bold text-[var(--mw-ink)] hover:border-teal-400 hover:text-teal-700">Unduh CSV</a>
            @endif
        </div>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">{{ $errors->first() }}</div>
        @endif

        <section class="mt-7 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-[var(--mw-ink)]">Filter mutasi</h2>
            <p class="mt-1 text-sm text-[var(--mw-muted)]">{{ $canViewAll ? 'Pilih pemilik, akun bank, dan rentang tanggal transaksi.' : 'Pilih akun bank dan rentang tanggal transaksi.' }}</p>
            <form method="GET" action="{{ route('reports.account-mutation') }}" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @if ($canViewAll)
                <label class="text-xs font-semibold text-[var(--mw-muted)]">Pemilik
                    <select name="owner" class="{{ $fieldClass }}" onchange="this.form.elements.account_id.value = ''">
                        <option value="">Semua pemilik</option>
                        @foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected((string) $ownerId === (string) $owner->id)>{{ $owner->name }}</option>@endforeach
                    </select>
                </label>
                @else
                <div class="text-xs font-semibold text-[var(--mw-muted)]">Pemilik<span class="mt-1.5 block py-2.5 text-sm text-[var(--mw-ink)]">Data saya</span></div>
                @endif
                <label class="text-xs font-semibold text-[var(--mw-muted)]">Akun bank
                    <select name="account_id" class="{{ $fieldClass }}">
                        <option value="" @selected($accountId === null)>Semua akun</option>
                        @foreach ($accounts as $item)
                            <option value="{{ $item->id }}" @selected((int) $accountId === (int) $item->id)>{{ $item->name }} · {{ $item->owner_name ?? 'Tanpa pemilik' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-[var(--mw-muted)]">Dari tanggal
                    <input type="date" name="start_date" value="{{ $startDate }}" class="{{ $fieldClass }}">
                </label>
                <label class="text-xs font-semibold text-[var(--mw-muted)]">Sampai tanggal
                    <input type="date" name="end_date" value="{{ $endDate }}" class="{{ $fieldClass }}">
                </label>
                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 xl:col-span-4">
                    <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Terapkan filter</button>
                    <a href="{{ route('reports.account-mutation') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[var(--mw-muted)] hover:bg-teal-50 hover:text-teal-700 dark:hover:bg-teal-900/30">Reset</a>
                </div>
            </form>
        </section>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm">
                <p class="text-sm font-medium text-[var(--mw-muted)]">Saldo sebelum periode</p>
                <strong class="mt-3 block text-xl font-extrabold tabular-nums text-[var(--mw-ink)]">Rp {{ number_format((float) $summary['opening'], 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-teal-50 p-5 shadow-sm dark:border-teal-800 dark:bg-teal-900/25">
                <p class="text-sm font-medium text-teal-700 dark:text-teal-200">Total masuk</p>
                <strong class="mt-3 block text-xl font-extrabold tabular-nums text-teal-800 dark:text-teal-100">Rp {{ number_format((float) $summary['debit'], 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm dark:border-rose-900 dark:bg-rose-950/25">
                <p class="text-sm font-medium text-rose-700 dark:text-rose-200">Total keluar</p>
                <strong class="mt-3 block text-xl font-extrabold tabular-nums text-rose-800 dark:text-rose-100">Rp {{ number_format((float) $summary['credit'], 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-2xl border border-teal-700 bg-gradient-to-br from-teal-700 to-teal-600 p-5 text-white shadow-sm">
                <p class="text-sm font-medium text-white/80">Saldo akhir periode</p>
                <strong class="mt-3 block text-xl font-extrabold tabular-nums">Rp {{ number_format((float) $summary['closing'], 2, ',', '.') }}</strong>
            </div>
        </div>

        <section class="mt-6 overflow-hidden rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[var(--mw-line)] px-5 py-5 sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-[var(--mw-ink)]">{{ $summary['account'] }}</h2>
                    <p class="mt-1 text-sm text-[var(--mw-muted)]">{{ $account?->bank_name ?? ($ownerId ? 'Seluruh akun pemilik terpilih' : 'Seluruh akun anggota') }}{{ $account?->account_number ? ' · '.$account->account_number : '' }}{{ $account?->owner_name ? ' · '.$account->owner_name : '' }}</p>
                </div>
                <form method="GET" action="{{ route('reports.account-mutation') }}" class="flex items-end gap-2">
                    @if ($ownerId)<input type="hidden" name="owner" value="{{ $ownerId }}">@endif
                    @if ($accountId)<input type="hidden" name="account_id" value="{{ $accountId }}">@endif
                    <input type="hidden" name="start_date" value="{{ $startDate }}"><input type="hidden" name="end_date" value="{{ $endDate }}">
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Per halaman
                        <select name="per_page" class="{{ $fieldClass }}" onchange="this.form.submit()">
                            @foreach ([10, 25, 50] as $size)<option value="{{ $size }}" @selected($pageSize === $size)>{{ $size }}</option>@endforeach
                        </select>
                    </label>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--mw-line)] text-sm">
                    <thead class="bg-teal-50/60 text-left text-xs font-bold uppercase tracking-wider text-[var(--mw-muted)] dark:bg-teal-900/20">
                        <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Akun</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3">Referensi dan keterangan</th><th class="px-5 py-3 text-right">Masuk</th><th class="px-5 py-3 text-right">Keluar</th><th class="px-5 py-3 text-right">Saldo</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--mw-line)] text-[var(--mw-ink)]">
                        @forelse ($rows as $row)
                            <tr class="{{ $row['code'] === 'SA' ? 'bg-amber-50/70 dark:bg-amber-900/15' : 'hover:bg-teal-50/40 dark:hover:bg-teal-900/10' }}">
                                <td class="whitespace-nowrap px-5 py-4"><span class="font-semibold">{{ \Carbon\Carbon::parse($row['date'])->translatedFormat('d M Y') }}</span><span class="mt-1 block text-xs text-[var(--mw-muted)]">Entry {{ \Carbon\Carbon::parse($row['entry_at'])->format('d M Y H:i') }}</span></td>
                                <td class="min-w-52 px-5 py-4 text-xs text-[var(--mw-muted)]">{{ $row['account'] }}</td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full bg-teal-50 px-2.5 py-1 text-xs font-bold text-teal-800 dark:bg-teal-900/30 dark:text-teal-200">{{ $row['code'] }}</span><span class="mt-1 block whitespace-nowrap text-xs text-[var(--mw-muted)]">{{ $row['type'] }}</span></td>
                                <td class="min-w-52 px-5 py-4"><span class="font-medium">{{ $row['desc'] }}</span><span class="mt-1 block text-xs text-[var(--mw-muted)]">{{ $row['ref'] }}</span></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-teal-700 dark:text-teal-300">{{ $row['debit'] > 0 ? 'Rp '.number_format($row['debit'], 2, ',', '.') : '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-rose-600 dark:text-rose-300">{{ $row['credit'] > 0 ? 'Rp '.number_format($row['credit'], 2, ',', '.') : '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums">Rp {{ number_format($row['running'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-[var(--mw-muted)]">Tidak ada mutasi pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--mw-line)] px-5 py-4 text-sm text-[var(--mw-muted)] sm:px-6">
                <span>{{ $rows->total() ? 'Menampilkan '.$rows->firstItem().'–'.$rows->lastItem().' dari '.number_format($rows->total(), 0, ',', '.').' mutasi' : 'Belum ada mutasi' }}</span>
                @if ($rows->hasPages()) {{ $rows->onEachSide(1)->links() }} @endif
            </div>
        </section>
    </div>
</x-app-layout>
