{{-- resources/views/auth/register.blade.php --}}
<x-guest-layout>
    {{-- Logo + caption (klik -> login) --}}
    <div class="mb-8 text-center">
        <a href="{{ route('login') }}" title="Kembali ke Login"
            class="inline-block rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="mx-auto h-20 sm:h-24 md:h-28 w-auto" />
        </a>
    </div>

    {{-- Judul yang ramah --}}
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Buat akun baru 📒</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Daftar untuk mulai mencatat dan memantau keuanganmu.
        </p>
    </div>

    {{-- Ringkasan error --}}
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-red-300" aria-live="polite">
            <p class="font-semibold text-red-200">Ada yang perlu diperbaiki:</p>
            <ul class="mt-2 ms-5 list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="registerForm" method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        {{-- Name --}}
        <div>
            <x-input-label for="name" :value="__('Nama')" />
            <div class="relative mt-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- user icon --}}
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24"
                        fill="currentColor">
                        <path
                            d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z" />
                    </svg>
                </span>
                <x-text-input id="name" name="name" type="text" class="block w-full ps-10" :value="old('name')"
                    required autofocus placeholder="Nama lengkap" />
            </div>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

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
                <x-text-input id="email" name="email" type="email" class="block w-full ps-10" :value="old('email')"
                    required placeholder="nama@domain.com" autocomplete="username" autocapitalize="off"
                    spellcheck="false" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        {{-- Password --}}
        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />
            <div class="relative mt-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- lock icon --}}
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24"
                        fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M7 9V7a5 5 0 1 1 10 0v2h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h1Zm2-2a3 3 0 0 1 6 0v2H9V7Z"
                            clip-rule="evenodd" />
                    </svg>
                </span>

                <button type="button" id="togglePassword"
                    class="absolute inset-y-0 right-0 me-2 my-1 rounded-md px-3 text-xs font-medium text-gray-500 hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Tampilkan
                </button>

                <x-text-input id="password" name="password" type="password" class="block w-full ps-10 pe-20" required
                    placeholder="Minimal 8 karakter" autocomplete="new-password" />
            </div>

            {{-- Caps Lock + Strength --}}
            <div class="mt-2 space-y-1">
                <p id="capsHint" class="hidden text-xs text-amber-400">Caps Lock aktif — periksa huruf besar/kecil.</p>
                <div class="h-1.5 w-full overflow-hidden rounded bg-gray-700">
                    <div id="pwdStrengthBar" class="h-full w-0 bg-indigo-500 transition-all"></div>
                </div>
                <p id="pwdStrengthText" class="text-xs text-gray-400">Kekuatan password: —</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Gunakan kombinasi huruf besar, kecil, angka, & simbol.
                </p>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- Confirm Password --}}
        <div>
            <x-input-label for="password_confirmation" :value="__('Konfirmasi Kata Sandi')" />
            <div class="relative mt-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center ps-3">
                    {{-- check-lock icon --}}
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24"
                        fill="currentColor">
                        <path
                            d="M12 1a5 5 0 0 1 5 5v2h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2h1V6a5 5 0 0 1 5-5Z" />
                        <path d="M10.5 15.5 9 14l-1.5 1.5L10.5 18 16 12.5 14.5 11z" />
                    </svg>
                </span>

                <button type="button" id="togglePassword2"
                    class="absolute inset-y-0 right-0 me-2 my-1 rounded-md px-3 text-xs font-medium text-gray-500 hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Tampilkan
                </button>

                <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                    class="block w-full ps-10 pe-20" required placeholder="Ulangi password"
                    autocomplete="new-password" />
            </div>
            <p id="matchHint" class="mt-2 text-xs text-gray-400">Ulangi password persis sama.</p>
        </div>

        {{-- Footer actions --}}
        <div class="mt-4 flex items-center justify-between">
            <a href="{{ route('login') }}"
                class="underline text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                Sudah punya akun? Login
            </a>

            <div class="flex items-center gap-2">
                {{-- Button ke Login (explicit) --}}
                <a href="{{ route('login') }}"
                    class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold
                          text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Ke Login
                </a>

                {{-- Submit Register --}}
                <button id="registerBtn" type="submit"
                    class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white
                               hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60">
                    REGISTER
                </button>
            </div>
        </div>

        <p class="text-xs text-gray-500 dark:text-gray-400">
            Dengan mendaftar, Anda menyetujui kebijakan privasi & ketentuan penggunaan.
        </p>
    </form>

    {{-- Interaksi: toggle pwd, caps lock, strength, match, loading --}}
    <script>
        (function() {
            const pwd = document.getElementById('password');
            const pwd2 = document.getElementById('password_confirmation');
            const t1 = document.getElementById('togglePassword');
            const t2 = document.getElementById('togglePassword2');
            const caps = document.getElementById('capsHint');
            const bar = document.getElementById('pwdStrengthBar');
            const label = document.getElementById('pwdStrengthText');
            const matchHint = document.getElementById('matchHint');
            const form = document.getElementById('registerForm');
            const btn = document.getElementById('registerBtn');

            // Show/hide
            const toggle = (input, btn) => {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.textContent = showing ? 'Tampilkan' : 'Sembunyikan';
                input.focus();
            };
            t1?.addEventListener('click', () => toggle(pwd, t1));
            t2?.addEventListener('click', () => toggle(pwd2, t2));

            // Caps Lock hint
            const setCaps = (e) => {
                if (!e.getModifierState) return;
                caps.classList.toggle('hidden', !e.getModifierState('CapsLock'));
            };
            ['keyup', 'keydown'].forEach(ev => pwd.addEventListener(ev, setCaps));

            // Password strength (sederhana)
            const strength = (v) => {
                let s = 0;
                if (v.length >= 8) s++;
                if (/[A-Z]/.test(v)) s++;
                if (/[a-z]/.test(v)) s++;
                if (/\d/.test(v)) s++;
                if (/[^A-Za-z0-9]/.test(v)) s++;
                return Math.min(s, 5);
            };
            const updateStrength = () => {
                const s = strength(pwd.value);
                const percent = [0, 20, 40, 60, 80, 100][s];
                bar.style.width = percent + '%';
                const texts = ['—', 'Sangat lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
                label.textContent = 'Kekuatan password: ' + texts[s];
            };
            pwd.addEventListener('input', updateStrength);
            updateStrength();

            // Match hint
            const updateMatch = () => {
                if (!pwd2.value) {
                    matchHint.textContent = 'Ulangi password persis sama.';
                    matchHint.className = 'mt-2 text-xs text-gray-400';
                } else if (pwd.value === pwd2.value) {
                    matchHint.textContent = 'Password cocok.';
                    matchHint.className = 'mt-2 text-xs text-emerald-400';
                } else {
                    matchHint.textContent = 'Password belum cocok.';
                    matchHint.className = 'mt-2 text-xs text-amber-400';
                }
            };
            ['input', 'change', 'keyup'].forEach(ev => {
                pwd.addEventListener(ev, updateMatch);
                pwd2.addEventListener(ev, updateMatch);
            });
            updateMatch();

            // Loading state
            form?.addEventListener('submit', () => {
                btn.disabled = true;
                btn.textContent = 'Mendaftar…';
            });
        })();
    </script>
</x-guest-layout>
