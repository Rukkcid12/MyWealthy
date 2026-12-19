{{-- resources/views/auth/login.blade.php --}}
<x-guest-layout>
    {{-- Judul --}}
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Halo, selamat datang kembali 👋</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Masuk untuk mengakses dashboard & catatan keuanganmu.
        </p>
    </div>

    {{-- Error / status --}}
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-red-300" aria-live="polite">
            <p class="font-semibold text-red-200">Ups, belum bisa masuk.</p>
            <ul class="mt-2 ms-5 list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <form id="loginForm" method="POST" action="{{ route('login', [], false) }}" class="space-y-5">
        @csrf

        {{-- Email --}}
        <div>
            <x-input-label for="email" :value="__('Surel')" />
            <div class="relative mt-1">
                {{-- ikon kiri --}}
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- mail icon --}}
                    <svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 20 20"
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

        {{-- Password --}}
        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />
            <div class="relative mt-1">
                {{-- ikon kiri --}}
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- lock icon --}}
                    <svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24"
                        fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M7 9V7a5 5 0 1 1 10 0v2h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h1Zm2-2a3 3 0 0 1 6 0v2H9V7Z"
                            clip-rule="evenodd" />
                    </svg>
                </span>

                {{-- tombol show/hide kanan --}}
                <button type="button" id="togglePassword"
                    class="absolute inset-y-0 right-0 me-2 my-1 rounded-md px-3 text-xs font-medium text-gray-500 hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Tampilkan
                </button>

                <x-text-input id="password" class="block w-full ps-10 pe-20" type="password" name="password"
                    placeholder="••••••••" required autocomplete="current-password" />
            </div>

            {{-- Caps Lock hint --}}
            <p id="capsHint" class="mt-2 hidden text-xs text-amber-400">Caps Lock aktif — periksa huruf besar/kecil.
            </p>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- Remember me --}}
        <div class="mt-2">
            <label for="remember_me" class="inline-flex select-none items-center gap-2">
                <input id="remember_me" type="checkbox"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="text-sm text-gray-600 dark:text-gray-300">Ingat saya di perangkat ini</span>
            </label>
        </div>

        {{-- Footer actions --}}
        <div class="mt-4 flex items-center justify-between">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white"
                    href="{{ route('password.request') }}">
                    Lupa password?
                </a>
            @endif

            <div class="flex items-center gap-2">
                {{--<a href="{{ route('register') }}"
                    class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold
                          text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    DAFTAR
                </a>--}}

                <button id="loginBtn" type="submit"
                    class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white
                               hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60">
                    MASUK
                </button>
            </div>
        </div>

        {{-- Catatan kecil --}}
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Dengan masuk, Anda menyetujui kebijakan privasi & ketentuan penggunaan.
        </p>
    </form>

    {{-- Interaksi kecil: toggle password, caps lock, loading --}}
    <script>
        (function() {
            const pwd = document.getElementById('password');
            const btn = document.getElementById('togglePassword');
            const hint = document.getElementById('capsHint');
            const form = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');

            // Toggle show/hide
            btn?.addEventListener('click', () => {
                const showing = pwd.type === 'text';
                pwd.type = showing ? 'password' : 'text';
                btn.textContent = showing ? 'Tampilkan' : 'Sembunyikan';
                pwd.focus();
            });

            // Caps Lock hint
            const updateCaps = (e) => {
                if (!e.getModifierState) return;
                const on = e.getModifierState('CapsLock');
                hint.classList.toggle('hidden', !on);
            };
            ['keyup', 'keydown'].forEach(ev => pwd.addEventListener(ev, updateCaps));

            // Loading state saat submit
            form?.addEventListener('submit', () => {
                loginBtn.disabled = true;
                const original = loginBtn.textContent;
                loginBtn.dataset.original = original;
                loginBtn.textContent = 'Memproses…';
            });
        })();
    </script>
</x-guest-layout>
