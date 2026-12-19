<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Pembayaran Piutang (Cash Receipts)
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            {{-- Notifikasi --}}
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-500/20 p-4 text-sm text-emerald-500">
                    {{ session('status') }}
                </div>
            @endif

            <div class="mb-4 flex justify-between">
                <div>
                    {{-- nanti bisa ditambah filter tanggal / keres --}}
                </div>
                <a href="{{ route('cash-receipts.create') }}"
                    class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    + Tambah Pembayaran
                </a>
            </div>

            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold mb-4">Daftar Pembayaran Piutang</h2>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                        Tanggal
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                        Piutang
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                        Akun
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                        Jumlah
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                                        Ref
                                    </th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($cashReceipts as $receipt)
                                    <tr>
                                        <td
                                            class="whitespace-nowrap px-4 py-2 text-sm text-gray-900 dark:text-gray-100">
                                            {{ $receipt->paid_at?->format('d/m/Y') }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-4 py-2 text-sm text-gray-900 dark:text-gray-100">
                                            {{-- sesuaikan field receivable yg kamu punya --}}
                                            {{ $receipt->receivable->title ?? ($receipt->receivable->description ?? 'Piutang #' . $receipt->receivable_id) }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-4 py-2 text-sm text-gray-900 dark:text-gray-100">
                                            {{ $receipt->openingBalance->name ?? 'Akun #' . $receipt->opening_balance_id }}
                                        </td>

                                        <td
                                            class="whitespace-nowrap px-4 py-2 text-right text-sm text-gray-900 dark:text-gray-100">
                                            {{ number_format($receipt->amount, 2, ',', '.') }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-4 py-2 text-sm text-gray-900 dark:text-gray-100">
                                            {{ $receipt->reference }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2 text-right text-sm">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('cash-receipts.edit', $receipt) }}"
                                                    class="text-xs font-semibold text-emerald-500 hover:text-emerald-400">
                                                    Edit
                                                </a>
                                                <form action="{{ route('cash-receipts.destroy', $receipt) }}"
                                                    method="POST" onsubmit="return confirm('Hapus pembayaran ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="text-xs font-semibold text-red-500 hover:text-red-400">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6"
                                            class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                            Belum ada pembayaran piutang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                        {{ $cashReceipts->links() }}
                    </div>
                </div>
            </div>
        </div>
</x-app-layout>
