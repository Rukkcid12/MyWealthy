@php
$groups = [
 'Utama'=>[
 ['grid','Dashboard','dashboard'],['wallet2','Kas & Bank','cashbank.index'],['pie-chart','Anggaran','anggaran.index']],
 'Transaksi'=>[
 ['arrow-down-left-circle','Pemasukan','pemasukan.transaksi.index'],['arrow-up-right-circle','Pengeluaran','pengeluaran.transaksi.index'],['arrow-left-right','Pindah Dana','pindah-dana.create'],['gift','Hadiah','gifts.index']],
 'Pengelolaan'=>[
 ['journal-text','Utang & Piutang',[
 'Utang'=>'hp.payables.index','Piutang'=>'hp.receivables.index','Pembayaran'=>'payment.index','Penerimaan'=>'cash-receipts.index']],
 ['bar-chart-line','Laporan',['Pemasukan'=>'reports.incomes','Pengeluaran'=>'reports.expenses','Mutasi akun'=>'reports.account-mutation']],
 ['database','Data Master',['Saldo awal'=>'saldo.awal.index','Penyesuaian saldo'=>'saldo.penyesuaian.index','Jenis pemasukan'=>'pemasukan.jenis.index','Jenis pengeluaran'=>'pengeluaran.jenis.index','Kreditur'=>'creditur.index','Debitur'=>'debitur.index','Kontak hadiah'=>'gift-people.index','Pengguna'=>'users.index']]]
];
@endphp
<div id="mwShade" hidden></div>
<aside id="mwSide" aria-label="Navigasi utama">
<a href="{{ route('dashboard') }}" class="mwBrand"><svg viewBox="0 0 40 40" width="36" height="36" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#52e3bd"/><path d="M8 26V14l7 10 6-10 6 10 5-13" stroke="#0c253b" fill="none" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round"/></svg>MyWealthy</a>
<nav>
@foreach($groups as $group=>$items)
<p>{{ $group }}</p>
@foreach($items as [$icon,$label,$dest])
@if(is_array($dest))
<details @if(request()->routeIs(...array_values($dest))) open @endif>
<summary><i class="bi bi-{{ $icon }}"></i>{{ $label }}<i class="bi bi-chevron-down"></i></summary>
@foreach($dest as $name=>$target)
<a href="{{ route($target) }}" @if(request()->routeIs($target)) aria-current="page" @endif>{{ $name }}</a>
@endforeach
</details>
@else
<a href="{{ route($dest) }}" @if(request()->routeIs($dest)) aria-current="page" @endif><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>
@endif
@endforeach
@endforeach
</nav>
<form method="POST" action="{{ route('logout') }}">@csrf
<button><i class="bi bi-box-arrow-right"></i>Keluar</button></form>
</aside>
<div id="mwBar">
<button id="mwToggle" aria-label="Buka atau tutup navigasi" aria-controls="mwSide"><i class="bi bi-layout-sidebar"></i></button>
<span>Keuangan keluarga</span>
<a href="{{ route('profile.edit') }}"><b>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</b>{{ auth()->user()->name }}<i class="bi bi-chevron-right"></i></a>
</div>
