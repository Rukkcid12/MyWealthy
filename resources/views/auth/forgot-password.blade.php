{{-- resources/views/auth/forgot-password.blade.php --}}
<x-guest-layout>
    {{-- Logo + caption (klik -> Login) --}}
    <div class="mb-8 text-center">
        <a href="{{ route('login') }}" title="Kembali ke Login"
            class="inline-block rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="mx-auto h-20 sm:h-24 md:h-28 w-auto" />
        </a>
    </div>

    {{-- Judul ramah --}}
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Lupa kata sandi? 🔑</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Masukkan alamat Surel. Kami akan mengirimkan link untuk membuat password baru.
        </p>
    </div>

    {{-- Status sukses / error --}}
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-red-300" aria-live="polite">
            <p class="font-semibold text-red-200">Ada yang perlu dicek:</p>
            <ul class="mt-2 ms-5 list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="forgotForm" method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        {{-- Email --}}
        <div>
            <x-input-label for="email" :value="__('Surel')" />
            <div class="relative mt-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- mail icon --}}
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 20 20"
                        fill="currentColor">
                        <path
                            d="M2.94 6.34A2 2 0 0 1 4.86 5h10.28a2 2 0 0 1 1.92 1.34l-7.06 4.12a1 1 0 0 1-1 0L2.94 6.34Z" />
                        <path
                            d="M18 8.12v5.88A2 2 0 0 1 16 16H4a2 2 0 0 1-2-2V8.12l6.47 3.78a3 3 0 0 0 3.06 0L18 8.12Z" />
                    </svg>
                </span>
                <x-text-input id="email" class="block w-full ps-10" type="email" name="email" :value="old('email')"
                    placeholder="nama@domain.com" required autofocus autocomplete="username" autocapitalize="off"
                    spellcheck="false" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        {{-- Actions --}}
        <div class="mt-4 flex items-center justify-between">
            <a href="{{ route('login') }}"
                class="underline text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                Kembali ke Login
            </a>

            <button id="sendBtn" type="submit"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white
                           hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60">
                ATUR ULANG KATA SANDI SUREL
            </button>
        </div>
    </form>

    {{-- Loading state saat submit --}}
    <script>
        (function() {
            const form = document.getElementById('forgotForm');
            const btn = document.getElementById('sendBtn');
            form?.addEventListener('submit', () => {
                btn.disabled = true;
                btn.textContent = 'Mengirim…';
            });
        })();
    </script>
</x-guest-layout>
