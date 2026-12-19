<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Pembayaran Hutang (Payment)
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
                <div></div>
                <a href="{{ route('payment.create') }}"
                    class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    + Tambah Pembayaran
                </a>
            </div>

            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    <h2 class="text-lg font-semibold mb-4">Daftar Pembayaran Hutang</h2>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Tanggal
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Hutang
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Akun Pembayaran
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Jumlah
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-300">
                                        Ref
                                    </th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                @forelse ($payments as $pay)
                                    <tr>
                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            {{ $pay->paid_at?->format('d/m/Y') }}
                                        </td>

                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            {{-- Nama kreditor --}}
                                            {{ $pay->payable->party->name ?? 'Hutang #' . $pay->payable_id }}

                                            {{-- Detail pokok dan sisa --}}
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                Pokok: Rp {{ number_format($pay->payable->loan_amount, 0, ',', '.') }},
                                                Sisa: Rp
                                                {{ number_format($pay->payable->outstanding_principal, 0, ',', '.') }}
                                            </div>
                                        </td>

                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            {{ $pay->openingBalance->name ?? 'Akun #' . $pay->opening_balance_id }}
                                        </td>

                                        <td class="px-4 py-2 text-sm whitespace-nowrap text-right">
                                            Rp {{ number_format($pay->amount, 0, ',', '.') }}
                                        </td>

                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            {{ $pay->reference ?? '-' }}
                                        </td>

                                        <td class="px-4 py-2 text-sm whitespace-nowrap text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('payment.edit', $pay) }}"
                                                    class="text-xs font-semibold text-emerald-500 hover:text-emerald-400">
                                                    Edit
                                                </a>

                                                <form action="{{ route('payment.destroy', $pay) }}" method="POST"
                                                    onsubmit="return confirm('Hapus pembayaran ini?')">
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
                                            Belum ada pembayaran hutang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                        {{ $payments->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
