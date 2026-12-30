<x-app-layout>
    @php
        $access = request()->attributes->get('menuAccess');
        $canCreate = $access?->allows('gifts.create') ?? false;
        $canEdit = $access?->allows('gifts.edit') ?? false;
        $canDelete = $access?->allows('gifts.destroy') ?? false;
        $canReply = $access?->allows('gifts.reply.form') ?? false;
        $canClose = $access?->allows('gifts.close') ?? false;
        $fieldClass = 'mt-1.5 block w-full rounded-xl border-[var(--mw-line)] bg-[var(--mw-paper)] text-sm text-[var(--mw-ink)] focus:border-teal-500 focus:ring-teal-500';
    @endphp
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        @include('gifts._close_prompt')
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Hubungan dan balas budi</p>
                <h1 class="mt-1 text-2xl font-extrabold text-[var(--mw-ink)] sm:text-3xl">Hadiah</h1>
                <p class="mt-2 text-sm text-[var(--mw-muted)]">Catat yang diterima dan diberikan. Kode hadiah membantu melacak balasan sampai Anda menandainya impas.</p>
            </div>
            @if ($canCreate)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('gifts.create', ['direction' => 'received']) }}" class="rounded-xl border border-[var(--mw-line)] bg-[var(--mw-paper)] px-4 py-2.5 text-sm font-bold text-[var(--mw-ink)] hover:border-teal-400">+ Terima hadiah</a>
                    <a href="{{ route('gifts.create', ['direction' => 'given']) }}" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">+ Beri hadiah</a>
                </div>
            @endif
        </div>
        @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:border-teal-800 dark:bg-teal-900/25 dark:text-teal-100">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">{{ $errors->first() }}</div>@endif

        <div class="mt-7 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm"><p class="text-sm font-medium text-[var(--mw-muted)]">Hadiah diterima</p><strong class="mt-3 block text-2xl font-extrabold text-[var(--mw-ink)]">{{ number_format($receivedTotal, 0, ',', '.') }}</strong><p class="mt-2 text-xs text-[var(--mw-muted)]">Kode induk yang dicatat</p></div>
            <a href="{{ route('gifts.index', ['tab' => 'received', 'status' => 'open']) }}" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm hover:border-amber-400 dark:border-amber-900 dark:bg-amber-950/25"><p class="text-sm font-medium text-amber-700 dark:text-amber-200">Masih outstanding</p><strong class="mt-3 block text-2xl font-extrabold text-amber-900 dark:text-amber-100">{{ number_format($receivedNotYet, 0, ',', '.') }}</strong><p class="mt-2 text-xs text-amber-700 dark:text-amber-200">Termasuk yang sudah dibalas sebagian</p></a>
            <div class="rounded-2xl border border-teal-200 bg-teal-50 p-5 shadow-sm dark:border-teal-800 dark:bg-teal-900/25"><p class="text-sm font-medium text-teal-700 dark:text-teal-200">Sudah impas</p><strong class="mt-3 block text-2xl font-extrabold text-teal-900 dark:text-teal-100">{{ number_format($receivedReplied, 0, ',', '.') }}</strong><p class="mt-2 text-xs text-teal-700 dark:text-teal-200">{{ number_format($givenTotal, 0, ',', '.') }} pemberian tercatat</p></div>
        </div>

        <nav class="mt-8 flex gap-1 border-b border-[var(--mw-line)]" aria-label="Arah hadiah">
            <a href="{{ route('gifts.index', ['tab' => 'received']) }}" class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'received' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Diterima</a>
            <a href="{{ route('gifts.index', ['tab' => 'given']) }}" class="border-b-2 px-4 py-3 text-sm font-bold {{ $tab === 'given' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-[var(--mw-muted)]' }}">Diberikan</a>
        </nav>

        <div class="mt-6">
            <x-data-grid id="gift-history" :rows="$gifts" :action="route('gifts.index')" :reset-url="route('gifts.index', ['tab' => $tab])"
                title="Riwayat hadiah" description="Cari kontak, acara, dan catatan hadiah."
                search-placeholder="Cari kontak, acara, atau catatan...">
                <x-slot:hidden><input type="hidden" name="tab" value="{{ $tab }}"></x-slot:hidden>
                <x-slot:filters>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Kontak
                        <select name="person_id" class="{{ $fieldClass }}"><option value="">Semua kontak</option>@foreach ($people as $person)<option value="{{ $person->id }}" @selected(request('person_id') == $person->id)>{{ $person->name }}</option>@endforeach</select>
                    </label>
                    <label class="text-xs font-semibold text-[var(--mw-muted)]">Bentuk hadiah
                        <select name="gift_type" class="{{ $fieldClass }}"><option value="">Semua bentuk</option><option value="item" @selected(request('gift_type') === 'item')>Barang</option><option value="cash" @selected(request('gift_type') === 'cash')>Uang</option><option value="service" @selected(request('gift_type') === 'service')>Jasa</option></select>
                    </label>
                    @if ($tab === 'received')
                        <label class="text-xs font-semibold text-[var(--mw-muted)]">Status
                            <select name="status" class="{{ $fieldClass }}"><option value="">Semua</option><option value="open" @selected(request('status') === 'open')>Outstanding</option><option value="closed" @selected(request('status') === 'closed')>Sudah impas</option><option value="not_yet" @selected(request('status') === 'not_yet')>Belum ada balasan</option></select>
                        </label>
                    @endif
                </x-slot:filters>
                <x-slot:head><tr><th class="px-5 py-3">Kode dan tanggal</th><th class="px-5 py-3">Kontak dan acara</th><th class="px-5 py-3">Bentuk</th><th class="px-5 py-3">Hubungan</th><th class="px-5 py-3">Nilai</th><th class="px-5 py-3 text-right">Aksi</th></tr></x-slot:head>
                <x-slot:body>
                    @forelse ($gifts as $gift)
                        <tr class="hover:bg-teal-50/40 dark:hover:bg-teal-900/10">
                            <td class="whitespace-nowrap px-5 py-4"><span class="font-bold text-teal-700 dark:text-teal-300">{{ $gift->code }}</span><span class="mt-1 block text-xs text-[var(--mw-muted)]">{{ $gift->gift_date?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</span></td>
                            <td class="px-5 py-4"><a href="{{ route('people.show', $gift->person) }}" class="font-semibold text-[var(--mw-ink)] hover:text-teal-700">{{ $gift->person?->name ?? 'Kontak tidak tersedia' }}</a><span class="mt-1 block max-w-xs truncate text-xs text-[var(--mw-muted)]">{{ $gift->event ?: ($gift->note ?: 'Tanpa catatan') }}</span></td>
                            <td class="px-5 py-4 text-[var(--mw-muted)]">{{ $gift->giftTypeLabel() }}</td>
                            <td class="px-5 py-4 text-xs">
                                @if ($gift->reply_to_gift_id)
                                    <span class="font-semibold text-[var(--mw-ink)]">Balasan untuk {{ $gift->originalGift?->code ?? 'kode tidak tersedia' }}</span>
                                @elseif ($gift->direction === 'received')
                                    <span class="font-bold {{ $gift->closed_at ? 'text-teal-700 dark:text-teal-300' : 'text-amber-700 dark:text-amber-300' }}">{{ $gift->statusLabel() }}</span>
                                    <span class="mt-1 block text-[var(--mw-muted)]">{{ $gift->replies_count }} balasan</span>
                                @else
                                    <span class="text-[var(--mw-muted)]">Pemberian pertama</span>
                                @endif
                                @if ($gift->expense)
                                    <span class="mt-1 block text-[var(--mw-muted)]">Pengeluaran #{{ $gift->expense_id }}{{ $gift->expense->trashed() ? ' · dihapus' : '' }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-semibold tabular-nums text-[var(--mw-ink)]">{{ $gift->estimated_value === null ? '—' : 'Rp '.number_format((float) $gift->estimated_value, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($gift->direction === 'received' && ! $gift->reply_to_gift_id && ! $gift->closed_at && $canReply)<a href="{{ route('gifts.reply.form', $gift) }}" class="text-teal-700 hover:underline dark:text-teal-300">Balas</a>@endif
                                    @if ($gift->direction === 'received' && ! $gift->reply_to_gift_id && $canClose)
                                        <form method="POST" action="{{ route($gift->closed_at ? 'gifts.reopen' : 'gifts.close', $gift) }}">@csrf<button type="submit" class="text-teal-700 hover:underline dark:text-teal-300">{{ $gift->closed_at ? 'Buka lagi' : 'Tandai impas' }}</button></form>
                                    @endif
                                    @if ($canEdit)<a href="{{ route('gifts.edit', $gift) }}" class="text-teal-700 hover:underline dark:text-teal-300">Edit</a>@endif
                                    @if ($canDelete)<form method="POST" action="{{ route('gifts.destroy', $gift) }}">@csrf @method('DELETE')<button type="submit" onclick="return confirm('Hapus hadiah ini?')" class="text-rose-600 hover:underline">Hapus</button></form>@endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-[var(--mw-muted)]">Belum ada hadiah yang cocok.</td></tr>
                    @endforelse
                </x-slot:body>
            </x-data-grid>
        </div>
    </div>
</x-app-layout>
