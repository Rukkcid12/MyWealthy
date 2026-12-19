<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Edit Orang Kado
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h2 class="text-lg font-semibold">Form Edit</h2>

                    <form method="POST" action="{{ route('gift-people.update', $giftPerson) }}" class="mt-4">
                        @csrf
                        @method('PUT')
                        @include('gift-people._form', ['giftPerson' => $giftPerson])
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
