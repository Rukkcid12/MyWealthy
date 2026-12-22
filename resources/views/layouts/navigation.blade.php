{{-- NAVBAR ATAS – Fixed, Full Width, Mobile hamburger SELALU tampil & setara profil --}}
<nav x-data="{
    open: false,       // hamburger (mobile)
    openTx: false,     // dropdown Transaksi (desktop)
    openMaster: false, // dropdown Master (desktop)
    openReport: false, // dropdown Laporan (desktop)
    openGift: false    // dropdown Kado (desktop)
}"
    class="fixed top-0 left-0 right-0 w-full z-[1000] bg-gray-900/95 backdrop-blur border-b border-gray-700">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">

            {{-- KIRI: Brand + Menu utama (desktop) --}}
            <div class="flex">
                {{-- Brand --}}
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="text-gray-100 font-bold text-lg">
                        My Wealthy
                    </a>
                </div>

                {{-- Menu utama (desktop) --}}
                <div class="hidden sm:flex items-center sm:ms-10 space-x-6">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-sm font-medium">
                        Dashboard
                    </x-nav-link>

                    {{-- ============ TRANSAKSI ============ --}}
                    <div class="relative">
                        <button
                            @click="
                                openTx = !openTx;
                                openMaster = false;
                                openReport = false;
                                openGift = false;
                            "
                            class="inline-flex items-center text-gray-200 hover:text-white transition">
                            Transaksi
                            <svg class="ms-1 h-4 w-4 transform transition-transform" :class="{ 'rotate-180': openTx }"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-cloak x-show="openTx" @click.outside="openTx=false" x-transition
                            class="absolute z-[1100] mt-2 w-56 rounded-xl bg-gray-800 ring-1 ring-black/10 shadow-lg overflow-hidden">
                            <a href="{{ route('saldo.awal.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('saldo.awal.*') ? 'bg-gray-700' : '' }}">Saldo
                                Awal</a>
                            <a href="{{ route('saldo.penyesuaian.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('saldo.penyesuaian.*') ? 'bg-gray-700' : '' }}">Penyesuaian
                                Saldo</a>
                            <div class="border-t border-gray-700/50 my-1"></div>
                            <a href="{{ route('pemasukan.transaksi.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('pemasukan.transaksi.*') ? 'bg-gray-700' : '' }}">Pemasukan</a>
                            <a href="{{ route('pengeluaran.transaksi.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('pengeluaran.transaksi.*') ? 'bg-gray-700' : '' }}">Pengeluaran</a>
                            <div class="border-t border-gray-700/50 my-1"></div>
                            <a href="{{ route('pindah-dana.create') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('pindah-dana.create') ? 'bg-gray-700' : '' }}">Pindah
                                Dana</a>
                            <div class="border-t border-gray-700/50 my-1"></div>
                            <a href="{{ route('hp.payables.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('hp.payables.*') ? 'bg-gray-700' : '' }}">Hutang</a>
                            <a href="{{ route('hp.receivables.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('hp.receivables.*') ? 'bg-gray-700' : '' }}">Piutang</a>
                            <a href="{{ route('cash-receipts.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('cash-receipts.*') ? 'bg-gray-700' : '' }}">Pembayaran
                                Piutang</a>
                            <a href="{{ route('payment.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('payment.index') ? 'bg-gray-700' : '' }}">Pembayaran
                                Hutang</a>
                        </div>
                    </div>

                    {{-- ============ MASTER ============ --}}
                    <div class="relative">
                        <button
                            @click="
                                openMaster = !openMaster;
                                openTx = false;
                                openReport = false;
                                openGift = false;
                            "
                            class="inline-flex items-center text-gray-200 hover:text-white transition">
                            Master
                            <svg class="ms-1 h-4 w-4 transform transition-transform"
                                :class="{ 'rotate-180': openMaster }" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-cloak x-show="openMaster" @click.outside="openMaster=false" x-transition
                            class="absolute z-[1100] mt-2 w-64 rounded-xl bg-gray-800 ring-1 ring-black/10 shadow-lg overflow-hidden">
                            <a href="{{ route('users.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('users.*') ? 'bg-gray-700' : '' }}">
                                Akun Pengguna</a>
                            <a href="{{ route('cashbank.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('cashbank.*') ? 'bg-gray-700' : '' }}">
                                Master Bank</a>
                            <a href="{{ route('debitur.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('debitur.*') ? 'bg-gray-700' : '' }}">
                                Debitur </a>
                            <a href="{{ route('creditur.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('creditur.*') ? 'bg-gray-700' : '' }}">
                                Kreditur </a>
                            <div class="border-t border-gray-700/50 my-1"></div>
                            <a href="{{ route('pemasukan.jenis.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('pemasukan.jenis.*') ? 'bg-gray-700' : '' }}">Jenis
                                Pemasukan</a>
                            <a href="{{ route('pengeluaran.jenis.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('pengeluaran.jenis.*') ? 'bg-gray-700' : '' }}">Jenis
                                Pengeluaran</a>
                            <div class="border-t border-gray-700/50 my-1"></div>
                        </div>
                    </div>

                    {{-- ============ LAPORAN ============ --}}
                    @php
                        use Illuminate\Support\Facades\Route as R;
                        $urlReportExpenses = R::has('reports.expenses')
                            ? route('reports.expenses')
                            : (R::has('expenses')
                                ? route('expenses')
                                : '#');
                        $urlReportIncomes = R::has('reports.incomes')
                            ? route('reports.incomes')
                            : (R::has('incomes')
                                ? route('incomes')
                                : '#');
                        $urlAccountMut = R::has('reports.account-mutation')
                            ? route('reports.account-mutation')
                            : (R::has('account-mutation')
                                ? route('account-mutation')
                                : '#');
                    @endphp
                    <div class="relative">
                        <button
                            @click="
                                openReport = !openReport;
                                openTx = false;
                                openMaster = false;
                                openGift = false;
                            "
                            class="inline-flex items-center text-gray-200 hover:text-white transition">
                            Laporan
                            <svg class="ms-1 h-4 w-4 transform transition-transform"
                                :class="{ 'rotate-180': openReport }" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-cloak x-show="openReport" @click.outside="openReport=false" x-transition
                            class="absolute z-[1100] mt-2 w-56 rounded-xl bg-gray-800 ring-1 ring-black/10 shadow-lg overflow-hidden">
                            <a href="{{ $urlReportExpenses }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('reports.expenses') || request()->routeIs('expenses') ? 'bg-gray-700' : '' }}">Pengeluaran</a>
                            <a href="{{ $urlReportIncomes }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('reports.incomes') || request()->routeIs('incomes') ? 'bg-gray-700' : '' }}">Pemasukan</a>
                            <a href="{{ $urlAccountMut }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('reports.account-mutation') || request()->routeIs('account-mutation') ? 'bg-gray-700' : '' }}">Mutasi
                                Akun</a>
                        </div>
                    </div>

                    {{-- Anggaran --}}
                    <x-nav-link :href="route('anggaran.index')" :active="request()->routeIs('anggaran.index')" class="text-sm font-medium">
                        Anggaran
                    </x-nav-link>

                    {{-- ============ KADO============ --}}
                    <div class="relative">
                        <button
                            @click="
                                openGift = !openGift;
                                openTx = false;
                                openMaster = false;
                                openReport = false;
                            "
                            class="inline-flex items-center text-gray-200 hover:text-white transition">
                            Kado
                            <svg class="ms-1 h-4 w-4 transform transition-transform"
                                :class="{ 'rotate-180': openGift }" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-cloak x-show="openGift" @click.outside="openGift=false" x-transition
                            class="absolute z-[1100] mt-2 w-56 rounded-xl bg-gray-800 ring-1 ring-black/10 shadow-lg overflow-hidden">
                            <a href="{{ route('gifts.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('gifts.*') ? 'bg-gray-700' : '' }}">
                                Data Kado
                            </a>
                            <a href="{{ route('gift-people.index') }}"
                                class="block px-4 py-2 text-sm text-gray-100 hover:bg-gray-700 {{ request()->routeIs('gift-people.*') ? 'bg-gray-700' : '' }}">
                                Pemberi Kado
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KANAN: Profil + HAMBURGER (mobile) dalam satu baris --}}
            <div class="flex items-center gap-2">

                {{-- Dropdown Profil (selalu ada) --}}
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            class="flex items-center text-sm font-medium text-gray-300 hover:text-white focus:outline-none transition">
                            <div class="uppercase tracking-wide">{{ Auth::user()->name ?? 'User' }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" viewBox="0 0 20 20">
                                    <path
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')"
                            class="text-gray-200 hover:bg-gray-800">Profile</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();"
                                class="text-gray-200 hover:bg-gray-800">Log Out</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>

                {{-- Tombol HAMBURGER (selalu tampil di mobile, setara dengan profil) --}}
                <button @click="open = !open"
                    class="sm:hidden inline-flex items-center gap-2 px-3 py-2 rounded-md
                           bg-gray-800 text-gray-200 hover:text-white hover:bg-gray-700
                           focus:outline-none transition"
                    aria-label="Buka menu">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span class="text-sm">Menu</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MENU RESPONSIVE (MOBILE) --}}
    {{-- BACKDROP (klik untuk menutup) --}}
    <div x-cloak x-show="open" class="fixed inset-0 z-[900] sm:hidden bg-black/40" @click="open=false"></div>

    {{-- PANEL MENU MOBILE: fixed di bawah navbar, full width, rapi --}}
    <div x-cloak x-show="open" class="fixed top-16 left-0 right-0 z-[950] sm:hidden">
        <div
            class="bg-gray-900 border-t border-gray-700 shadow-xl
              max-h-[calc(100vh-4rem)] overflow-y-auto px-4 py-3">

            {{-- Dashboard --}}
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" @click="open=false">
                Dashboard
            </x-responsive-nav-link>

            {{-- ========= Transaksi (collapsible) ========= --}}
            <div x-data="{ mTx: {{ request()->routeIs('pemasukan.transaksi.*') || request()->routeIs('pengeluaran.transaksi.*') || request()->routeIs('pindah-dana.*') || request()->routeIs('hp.payables.*') || request()->routeIs('hp.receivables.*') ? 'true' : 'false' }} }"
                class="border-t border-gray-700/60 pt-2 mt-2">
                <button @click="mTx=!mTx"
                    class="w-full flex items-center justify-between px-1 py-2 text-sm font-medium text-gray-300 hover:text-white">
                    <span>Transaksi</span>
                    <svg class="h-4 w-4 transform transition" :class="{ 'rotate-180': mTx }" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-cloak x-show="mTx" x-transition class="ps-4 mt-1 space-y-1">
                    <x-responsive-nav-link :href="route('saldo.awal.index')" :active="request()->routeIs('saldo.awal.*')" @click="open=false">Saldo Awal</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('saldo.penyesuaian.index')" :active="request()->routeIs('saldo.penyesuaian.*')" @click="open=false">Penyesuaian Saldo</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('pemasukan.transaksi.index')" :active="request()->routeIs('pemasukan.transaksi.*')" @click="open=false">Pemasukan</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('pengeluaran.transaksi.index')" :active="request()->routeIs('pengeluaran.transaksi.*')" @click="open=false">Pengeluaran</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('pindah-dana.create')" :active="request()->routeIs('pindah-dana.create')" @click="open=false">Pindah Dana</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('hp.payables.index')" :active="request()->routeIs('hp.payables.*')" @click="open=false">Hutang</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('hp.receivables.index')" :active="request()->routeIs('hp.receivables.*')" @click="open=false">Piutang</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('cash-receipts.index')" :active="request()->routeIs('cash-receipts.*')" @click="open=false">Pembayaran Piutang</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('payment.index')" :active="request()->routeIs('payment.*')" @click="open=false">Pembayaran Hutang</x-responsive-nav-link>
                </div>
            </div>

            {{-- ========= Master (collapsible) ========= --}}
            <div x-data="{ mMaster: {{ request()->routeIs('cashbank.*') || request()->routeIs('debitur.*') || request()->routeIs('creditur.*') || request()->routeIs('pemasukan.jenis.*') || request()->routeIs('pengeluaran.jenis.*') || request()->routeIs('users.*') ? 'true' : 'false' }} }"
                class="border-t border-gray-700/60 pt-2 mt-2">
                <button @click="mMaster=!mMaster"
                    class="w-full flex items-center justify-between px-1 py-2 text-sm font-medium text-gray-300 hover:text-white">
                    <span>Master</span>
                    <svg class="h-4 w-4 transform transition" :class="{ 'rotate-180': mMaster }" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-cloak x-show="mMaster" x-transition class="ps-4 mt-1 space-y-1">
                    <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')" @click="open=false">Akun Pengguna</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('cashbank.index')" :active="request()->routeIs('cashbank.*')" @click="open=false">Master Bank</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('debitur.index')" :active="request()->routeIs('debitur.*')" @click="open=false">Debitur</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('creditur.index')" :active="request()->routeIs('creditur.*')" @click="open=false">Kreditur</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('pemasukan.jenis.index')" :active="request()->routeIs('pemasukan.jenis.*')" @click="open=false">Jenis Pemasukan</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('pengeluaran.jenis.index')" :active="request()->routeIs('pengeluaran.jenis.*')" @click="open=false">Jenis Pengeluaran</x-responsive-nav-link>
                </div>
            </div>

            {{-- ========= Laporan (collapsible) ========= --}}
            @php
                $urlReportExpenses = \Illuminate\Support\Facades\Route::has('reports.expenses')
                    ? route('reports.expenses')
                    : (\Illuminate\Support\Facades\Route::has('expenses') ? route('expenses') : '#');
                $urlReportIncomes = \Illuminate\Support\Facades\Route::has('reports.incomes')
                    ? route('reports.incomes')
                    : (\Illuminate\Support\Facades\Route::has('incomes') ? route('incomes') : '#');
                $urlAccountMut = \Illuminate\Support\Facades\Route::has('reports.account-mutation')
                    ? route('reports.account-mutation')
                    : (\Illuminate\Support\Facades\Route::has('account-mutation') ? route('account-mutation') : '#');
            @endphp

            <div x-data="{ mRpt: {{ request()->routeIs('reports.*') || request()->routeIs('incomes') || request()->routeIs('expenses') || request()->routeIs('account-mutation') ? 'true' : 'false' }} }"
                class="border-t border-gray-700/60 pt-2 mt-2">
                <button @click="mRpt=!mRpt"
                    class="w-full flex items-center justify-between px-1 py-2 text-sm font-medium text-gray-300 hover:text-white">
                    <span>Laporan</span>
                    <svg class="h-4 w-4 transform transition" :class="{ 'rotate-180': mRpt }" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-cloak x-show="mRpt" x-transition class="ps-4 mt-1 space-y-1">
                    <x-responsive-nav-link :href="$urlReportExpenses" :active="request()->routeIs('reports.expenses') || request()->routeIs('expenses')" @click="open=false">Pengeluaran</x-responsive-nav-link>
                    <x-responsive-nav-link :href="$urlReportIncomes" :active="request()->routeIs('reports.incomes') || request()->routeIs('incomes')" @click="open=false">Pemasukan</x-responsive-nav-link>
                    <x-responsive-nav-link :href="$urlAccountMut" :active="request()->routeIs('reports.account-mutation') || request()->routeIs('account-mutation')" @click="open=false">Mutasi Akun</x-responsive-nav-link>
                </div>
            </div>

            {{-- Anggaran --}}
            <x-responsive-nav-link :href="route('anggaran.index')" :active="request()->routeIs('anggaran.index')" @click="open=false">
                Anggaran
            </x-responsive-nav-link>

            {{-- ========= Kado (MOBILE)======== --}}
            <div x-data="{ mGift: {{ request()->routeIs('gifts.*') || request()->routeIs('gift-people.*') ? 'true' : 'false' }} }"
                class="border-t border-gray-700/60 pt-2 mt-2">
                <button @click="mGift=!mGift"
                    class="w-full flex items-center justify-between px-1 py-2 text-sm font-medium text-gray-300 hover:text-white">
                    <span>Kado</span>
                    <svg class="h-4 w-4 transform transition" :class="{ 'rotate-180': mGift }" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-cloak x-show="mGift" x-transition class="ps-4 mt-1 space-y-1">
                    <x-responsive-nav-link :href="route('gifts.index')" :active="request()->routeIs('gifts.*')" @click="open=false">
                        Data Kado
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('gift-people.index')" :active="request()->routeIs('gift-people.*')" @click="open=false">
                        Pemberi Kado
                    </x-responsive-nav-link>
                </div>
            </div>

        </div>
    </div>
</nav>

{{-- spacer agar konten tidak tertutup nav fixed --}}
<div class="h-16"></div>
