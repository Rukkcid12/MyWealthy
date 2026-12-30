@php
    $closeGiftId = session('ask_close_gift_id');
    $closeGift = $closeGiftId ? \App\Models\Gift::find($closeGiftId) : null;
    $canCloseGift = request()->attributes->get('menuAccess')?->allows('gifts.close') ?? false;
@endphp
@if ($closeGift && ! $closeGift->closed_at && $canCloseGift)
    <div x-data="{ open: true }" x-show="open" x-cloak class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/60 p-4" @keydown.escape.window="open = false" @click.self="open = false">
        <div role="dialog" aria-modal="true" aria-labelledby="gift-close-title" class="w-full max-w-md rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-6 shadow-2xl">
            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-teal-700 dark:text-teal-300">Konfirmasi balas budi</p>
            <h2 id="gift-close-title" class="mt-2 text-xl font-extrabold text-[var(--mw-ink)]">Apakah {{ $closeGift->code }} sudah impas?</h2>
            <p class="mt-3 text-sm leading-6 text-[var(--mw-muted)]">Jika belum, kode ini tetap outstanding dan dapat dihubungkan ke pemberian berikutnya.</p>
            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <button type="button" @click="open = false" class="rounded-xl border border-[var(--mw-line)] px-4 py-2.5 text-sm font-bold text-[var(--mw-ink)]">Belum, tetap outstanding</button>
                <form method="POST" action="{{ route('gifts.close', $closeGift) }}">@csrf
                    <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">Ya, tandai impas</button>
                </form>
            </div>
        </div>
    </div>
@endif
