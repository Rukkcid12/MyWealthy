<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Tambah Pembayaran Piutang
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6">
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('cash-receipts.store') }}" method="POST">
                        @include('cash-receipts._form', [
                            'cashReceipt' => new \App\Models\CashReceipt(),
                            'receivables' => $receivables,
                            'accounts' => $accounts,
                        ])
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
