<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-10 bg-gray-100 dark:bg-gray-900">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Top avatar (freeze/preview) --}}
            <div class="flex items-center gap-4 mb-6">
                @if (Auth::user()->photo)
                    <img src="{{ asset('storage/' . Auth::user()->photo) . '?v=' . optional(Auth::user()->updated_at)->timestamp }}"
                        alt="Foto Profil"
                        class="w-24 h-24 md:w-32 md:h-32 rounded-full object-cover border border-gray-600 shadow" />
                @else
                    <div
                        class="w-24 h-24 md:w-32 md:h-32 rounded-full bg-gray-500 flex items-center justify-center text-white text-3xl">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                @endif

                {{-- Baris email + tombol ganti foto (kanan) --}}
                <div class="text-center sm:text-left">
                    {{-- Nama tetap besar --}}
                    <h2 class="text-xl font-bold text-gray-100">
                        {{ $user->name }}
                    </h2>

                    {{-- Email + tombol ganti foto di kanan --}}
                    <div class="mt-1 flex items-center gap-3 text-sm text-gray-400">
                        <span>{{ $user->email }}</span>

                        {{-- Form upload foto --}}
                        <form id="quickPhotoForm" method="post" action="{{ route('profile.update') }}"
                            enctype="multipart/form-data" class="inline">
                            @csrf
                            @method('patch')

                            <input id="quickPhotoInput" type="file" name="photo"
                                accept="image/png,image/jpeg,image/jpg,image/webp" class="hidden">

                            <button type="button" id="choosePhotoBtn"
                                class="px-3 py-1 rounded-md text-xs font-medium
                                        bg-indigo-600 text-white hover:bg-indigo-700
                                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                Ganti Foto
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tabs (pure CSS, radio) --}}
            <div class="border-b border-gray-200 dark:border-gray-700">
                <div class="px-4 sm:px-6 lg:px-8">
                    <div id="profileTabs"
                        class="flex items-center gap-2 overflow-x-auto no-scrollbar
                        bg-gray-800/40 border border-gray-700 rounded-xl p-1
                        max-w-5xl mx-auto">
                        <button type="button" data-tab="general"
                            class="tab-btn px-3 py-2 rounded-md text-sm font-medium
                        bg-indigo-600 text-white whitespace-nowrap">Informasi
                            Umum</button>
                        <button type="button" data-tab="address"
                            class="tab-btn px-3 py-2 rounded-md text-sm font-medium
                        text-gray-300 hover:bg-gray-700 whitespace-nowrap">Alamat</button>
                        <button type="button" data-tab="security"
                            class="tab-btn px-3 py-2 rounded-md text-sm font-medium
                        text-gray-300 hover:bg-gray-700 whitespace-nowrap">Update
                            Password</button>
                        <button type="button" data-tab="danger"
                            class="tab-btn px-3 py-2 rounded-md text-sm font-medium
                        text-red-400 hover:bg-gray-700 whitespace-nowrap">Delete
                            Account</button>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-gray-800 rounded-lg mt-6">
                <div class="p-6" id="profilePanels">
                    <div id="panel-general">
                        @include('profile.partials.Form-General-Information-form')
                    </div>

                    <div id="panel-address" class="hidden">
                        @include('profile.partials.Form-Address-Information-form')
                    </div>

                    <div id="panel-security" class="hidden">
                        @include('profile.partials.update-password-form')
                    </div>

                    <div id="panel-danger" class="hidden">
                        @unless(request()->attributes->get('menuAccess')->admin)
                            @include('profile.partials.delete-user-form')
                        @else
                            <p>Akun administrator tidak dapat dihapus dari profil.</p>
                        @endunless
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = document.querySelectorAll('#profileTabs .tab-btn');
                const panels = {
                    general: document.getElementById('panel-general'),
                    address: document.getElementById('panel-address'),
                    security: document.getElementById('panel-security'),
                    danger: document.getElementById('panel-danger'),
                };

                function activate(name) {
                    // tampilkan panel
                    Object.values(panels).forEach(p => p.classList.add('hidden'));
                    panels[name].classList.remove('hidden');

                    // style tombol aktif
                    tabs.forEach(btn => {
                        const active = btn.dataset.tab === name;
                        btn.classList.toggle('bg-indigo-600', active);
                        btn.classList.toggle('text-white', active);
                        btn.classList.toggle('text-gray-300', !active && btn.dataset.tab !== 'danger');
                        btn.classList.toggle('text-red-400', !active && btn.dataset.tab === 'danger');
                    });
                }

                tabs.forEach(btn => btn.addEventListener('click', () => activate(btn.dataset.tab)));
                activate('general'); // default tab
            });
        </script>
        <style>
            .no-scrollbar {
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .no-scrollbar::-webkit-scrollbar {
                display: none;
            }
        </style>

</x-app-layout>
