@php
$groups = [
 'Utama'=>[
 ['grid','Dashboard','dashboard'],['pie-chart','Anggaran','anggaran.index']],
 'Transaksi'=>[
 ['wallet','Saldo Awal','saldo.awal.index'],['layers','Penyesuaian Saldo','saldo.penyesuaian.index'],['arrow-down-left-circle','Pemasukan','pemasukan.transaksi.index'],['arrow-up-right-circle','Pengeluaran','pengeluaran.transaksi.index'],['arrow-left-right','Pindah Dana','pindah-dana.create'],['gift','Hadiah','gifts.index'],
 ['journal-text','Utang & Piutang',[
 'Utang'=>'hp.payables.index','Piutang'=>'hp.receivables.index','Pembayaran'=>'payment.index','Penerimaan'=>'cash-receipts.index']]],
 'Pengelolaan'=>[
 ['bar-chart-line','Laporan',['Pemasukan'=>'reports.incomes','Pengeluaran'=>'reports.expenses','Mutasi akun'=>'reports.account-mutation']],
 ['database','Master Data',['User Account'=>'users.index','Master Bank'=>'cashbank.index','Debitur'=>'debitur.index','Kreditur'=>'creditur.index','Jenis pemasukan'=>'pemasukan.jenis.index','Jenis pengeluaran'=>'pengeluaran.jenis.index','Kontak hadiah'=>'gift-people.index']]]
];
$access = request()->attributes->get('menuAccess') ?? new App\Services\MenuAccess(auth()->user());
$groups = $access->navigation($groups);
@endphp
<div id="mwShade" hidden></div>
<aside id="mwSide" aria-label="Navigasi utama">
<a href="{{ route('dashboard') }}" class="mwBrand" aria-label="MyWealthy">@include('layouts.mark')MyWealthy</a>
<nav>
@foreach($groups as $group=>$items)
<p>{{ $group }}</p>
@foreach($items as [$icon,$label,$dest])
@if(is_array($dest))
<details @if($label === 'Master Data' || request()->routeIs(...array_keys($dest)) || ($label === 'Utang & Piutang' && request()->routeIs('hp.payables.*', 'hp.receivables.*', 'payment.*', 'cash-receipts.*'))) open @endif>
<summary aria-label="{{ $label }}" title="{{ $label }}"><i class="mw-icon icon-{{ $icon }}"></i>{{ $label }}<i class="mw-icon icon-chevron-down"></i></summary>
@foreach($dest as $target=>$name)
<a href="{{ route($target) }}" @if(request()->routeIs($target)) aria-current="page" @endif>{{ $name }}</a>
@endforeach
</details>
@else
<a aria-label="{{ $label }}" title="{{ $label }}" href="{{ route($dest) }}" @if(request()->routeIs($dest)) aria-current="page" @endif><i class="mw-icon icon-{{ $icon }}"></i>{{ $label }}</a>
@endif
@endforeach
@endforeach
</nav>
<form method="POST" action="{{ route('logout') }}">@csrf
<button aria-label="Keluar" title="Keluar"><i class="mw-icon icon-box-arrow-right"></i>Keluar</button></form>
</aside>
<div id="mwBar">
<button id="mwToggle" aria-label="Buka atau tutup navigasi" aria-controls="mwSide"><i class="mw-icon icon-layout-sidebar"></i></button>
<span>Keuangan keluarga</span>
<select id="mwThemeSelect" class="mwThemeSelect" aria-label="Tema tampilan" title="Tema tampilan">
    <option value="default">Default</option>
    <option value="light">Light</option>
    <option value="dark">Night</option>
</select>
<a href="{{ route('profile.edit') }}"><b>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</b>{{ auth()->user()->name }}<i class="mw-icon icon-chevron-right"></i></a>
</div>
