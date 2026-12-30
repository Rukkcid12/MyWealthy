<x-app-layout>
    @include('gifts._close_prompt')
    <div class="mx-auto max-w-5xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <a href="{{ route('people.index') }}" class="text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">← Semua kontak</a>
        <p class="mt-6 text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Master Data · Kontak</p>
        <h1 class="mt-1 text-3xl font-extrabold text-[var(--mw-ink)]">{{ $person->name }}</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">{{ collect([$person->relation, $person->phone, $person->email])->filter()->join(' · ') ?: 'Belum ada detail tambahan' }}</p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([['Debitur', $person->receivables_count], ['Kreditur', $person->payables_count], ['Hadiah diterima', $receivedCount], ['Hadiah diberikan', $givenCount], ['Outstanding', $notYetCount]] as [$label, $count])
                <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm"><p class="text-sm text-[var(--mw-muted)]">{{ $label }}</p><p class="mt-2 text-2xl font-extrabold text-[var(--mw-ink)]">{{ $count }}</p></div>
            @endforeach
        </div>

        <section class="mt-6 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><h2 class="text-lg font-bold text-[var(--mw-ink)]">Riwayat hadiah</h2><p class="text-sm text-[var(--mw-muted)]">{{ $notYetCount }} kode hadiah diterima masih outstanding.</p></div>
                @if (request()->attributes->get('menuAccess')?->allows('gifts.create'))
                    <a href="{{ route('gifts.create', ['person_id' => $person->id]) }}" class="rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700">Catat hadiah</a>
                @endif
            </div>
            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-[var(--mw-line)] text-[var(--mw-muted)]"><tr><th class="p-3">Kode</th><th class="p-3">Tanggal</th><th class="p-3">Arah</th><th class="p-3">Jenis</th><th class="p-3">Acara</th><th class="p-3">Status</th></tr></thead>
                    <tbody>
                        @forelse ($history as $gift)
                            <tr class="border-b border-[var(--mw-line)]">
                                <td class="p-3 font-bold text-teal-700 dark:text-teal-300">{{ $gift->code }}</td>
                                <td class="p-3">{{ $gift->gift_date?->format('d M Y') ?: '—' }}</td>
                                <td class="p-3">{{ $gift->direction === 'received' ? 'Diterima' : 'Diberikan' }}</td>
                                <td class="p-3">{{ $gift->giftTypeLabel() }}</td>
                                <td class="p-3">{{ $gift->event ?: '—' }}</td>
                                <td class="p-3">{{ $gift->reply_to_gift_id ? 'Balasan untuk '.$gift->originalGift?->code : $gift->statusLabel() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-[var(--mw-muted)]">Belum ada riwayat hadiah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
