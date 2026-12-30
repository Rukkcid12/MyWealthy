<x-app-layout>
    <div class="mx-auto max-w-4xl px-4 pb-12 pt-8 sm:px-6 lg:px-8">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-teal-700 dark:text-teal-300">Transaksi hadiah</p>
        <h1 class="mt-1 text-2xl font-extrabold text-[var(--mw-ink)] sm:text-3xl">Edit {{ $gift->code }}</h1>
        <p class="mt-2 text-sm text-[var(--mw-muted)]">Perbarui detail hadiah dan hubungannya dengan hadiah induk atau pengeluaran.</p>
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200"><strong>Periksa kembali data:</strong><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="mt-7 rounded-2xl border border-[var(--mw-line)] bg-[var(--mw-paper)] p-5 shadow-sm sm:p-7">
            @if ($gift->direction === 'received' && ! $gift->reply_to_gift_id)
                <div class="mb-6 rounded-xl bg-teal-50 p-4 text-sm text-teal-900 dark:bg-teal-900/25 dark:text-teal-100">
                    {{ $gift->statusLabel() }} · {{ $gift->replies()->count() }} balasan tercatat.
                    @if (! $gift->closed_at && (request()->attributes->get('menuAccess')?->allows('gifts.reply.form') ?? false))
                        <a href="{{ route('gifts.reply.form', $gift) }}" class="ml-2 font-bold underline">Tambah balasan</a>
                    @endif
                </div>
            @endif
            <form method="POST" action="{{ route('gifts.update', $gift) }}">@csrf @method('PUT')
                @include('gifts._form', ['direction' => $gift->direction])
            </form>
        </section>
    </div>
</x-app-layout>
