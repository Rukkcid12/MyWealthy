<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Tambah Kado
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">

            {{-- Error summary --}}
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-500/20 p-4 text-sm text-red-500">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="mb-4 flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold">Form Kado</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Isi seperlunya. Semua field selain orang & arah bisa dikosongkan.
                            </p>
                        </div>

                        <a href="{{ route('gifts.index', ['tab' => ($direction ?? 'received')]) }}"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50
                                   dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                            Kembali
                        </a>
                    </div>

                    <form method="POST" action="{{ route('gifts.store') }}" class="space-y-6">
                        @csrf
                        {{-- penting: bawa default arah dari tombol tambah --}}
                        <input type="hidden" name="direction" value="{{ old('direction', $direction ?? 'received') }}">

                        @include('gifts._form')
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
