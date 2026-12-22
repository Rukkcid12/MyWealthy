@extends('layouts.app')
@php
    $tabs = [
        'users.index' => ['User Account', 'icon-people'],
        'iam.groups' => ['Security Group', 'icon-people-fill'],
        'iam.menus' => ['Menu Maintenance', 'icon-diagram-3'],
        'iam.access' => ['Menu Security Rule', 'icon-shield-check'],
        'iam.actions' => ['Button Security ID', 'icon-key'],
    ];
    $help = [
        'users.index' => 'Kelola akun, status, grup keamanan, dan izin khusus pengguna.',
        'iam.groups' => 'Kelola grup keamanan dan anggota yang memperoleh akses.',
        'iam.menus' => 'Atur nama, status, dan urutan menu yang tampil di sidebar.',
        'iam.access' => 'Pilih menu dan grup, lalu atur izin setiap aksi.',
        'iam.actions' => 'Kelola label dan status aksi yang menjadi Security ID menu.',
    ];
@endphp
@section('title', $tabs[$page][0])
@section('content')
<div id="iam" class="iam-console">
    <div class="iam-heading">
        <div>
            <div class="iam-title"><i class="mw-icon icon-shield-lock"></i> User Access Management</div>
            <h1>{{ $tabs[$page][0] }}</h1>
            <p>{{ $help[$page] }}</p>
        </div>
        <span class="iam-heading-icon"><i class="mw-icon icon-shield-lock-fill"></i></span>
    </div>

    <div class="iam-overview" aria-label="Ringkasan IAM">
        <div><small>User Account</small><strong>{{ $userCount }}</strong><i class="mw-icon icon-people"></i></div>
        <div><small>Security Group</small><strong>{{ $groups->count() }}</strong><i class="mw-icon icon-people-fill"></i></div>
        <div><small>Menu Maintenance</small><strong>{{ $menus->count() }}</strong><i class="mw-icon icon-diagram-3"></i></div>
        <div><small>Security ID</small><strong>{{ $actions->sum(fn ($items) => $items->count()) }}</strong><i class="mw-icon icon-key"></i></div>
    </div>

    <nav class="iam-tabs" aria-label="Bagian User Access Management">
        @foreach($tabs as $url => [$title, $icon])
            <a href="{{ route($url) }}" @if($page === $url) aria-current="page" @endif><i class="mw-icon {{ $icon }}"></i>{{ $title }}</a>
        @endforeach
    </nav>

    @if(session('success')) <div class="iam-message" role="status"><i class="mw-icon icon-check-circle-fill"></i>{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="iam-message error" role="alert"><i class="mw-icon icon-exclamation-circle-fill"></i>{{ $errors->first() }}</div> @endif

    @if($page === 'users.index')
        <section class="iam-card">
            <div class="iam-card-head">
                <div><small>LANGKAH 1 · USER ACCOUNT</small><h2>Manajemen akun pengguna</h2><p>Daftarkan pengguna lebih dulu, lalu buat master bank dan tetapkan pemiliknya.</p></div>
                <a class="primary" href="{{ route('users.create') }}"><i class="mw-icon icon-plus-lg"></i> Tambah akun</a>
            </div>
            <div class="iam-card-body">
                <form method="get" class="iam-filter"><label for="iam-user-search">Cari pengguna</label><input id="iam-user-search" name="q" type="search" value="{{ request('q') }}" placeholder="Nama atau email"><button>Cari</button></form>
                <div class="iam-table-wrap"><table class="iam-table">
                    <thead><tr><th>Pengguna</th><th>Status</th><th>Security Group</th><th>Tindakan</th></tr></thead>
                    <tbody>
                    @forelse($users as $account)
                        <tr>
                            <td><strong>{{ $account->name }}</strong><small>{{ $account->email }} @if($account->is(auth()->user())) · Anda @endif</small></td>
                            <td><span class="iam-badge {{ $account->is_active ? 'allow' : 'deny' }}">{{ $account->is_active ? 'AKTIF' : 'NONAKTIF' }}</span></td>
                            <td>
                                @forelse($members->where('user_id', $account->id) as $member)
                                    @php($memberGroup = $groups->firstWhere('id', $member->group_id))
                                    @if($memberGroup)<span class="iam-chip">{{ $memberGroup->name }}</span>@endif
                                @empty <span class="iam-muted">Belum ada grup</span> @endforelse
                            </td>
                            <td><div class="iam-row-actions"><a href="{{ route('users.edit', $account) }}">Edit</a>@if(request()->attributes->get('menuAccess')?->allows('cashbank.index'))<a href="{{ route('cashbank.index', ['user_id' => $account->id]) }}">Bank ({{ $account->cash_banks_count }})</a>@endif@unless($account->is(auth()->user()))<a href="{{ route('iam.user-rules', $account) }}">Hak akses</a>@endunless</div></td>
                        </tr>
                        @unless($account->is(auth()->user()))
                        <tr class="iam-subrow"><td colspan="4"><details><summary>Atur grup dan status {{ $account->name }}</summary>
                            <form method="post" action="{{ route('iam.membership', $account) }}" class="iam-membership">
                                @csrf @method('PUT')
                                <div class="iam-check-grid">
                                    @foreach($groups as $item)
                                        <label><input type="checkbox" name="groups[]" value="{{ $item->id }}" @checked($members->where('user_id', $account->id)->contains('group_id', $item->id))>{{ $item->name }}</label>
                                    @endforeach
                                </div>
                                <label><input type="checkbox" name="active" value="1" @checked($account->is_active)> Akun aktif</label>
                                <button>Simpan akses</button>
                            </form>
                        </details></td></tr>
                        @endunless
                    @empty <tr><td colspan="4" class="iam-empty">Pengguna tidak ditemukan.</td></tr> @endforelse
                    </tbody>
                </table></div>
                {{ $users->withQueryString()->links() }}
            </div>
        </section>
    @elseif($page === 'iam.groups')
        <section class="iam-card">
            <div class="iam-card-head"><div><small>SECURITY GROUP</small><h2>Manajemen grup keamanan</h2></div></div>
            <div class="iam-card-body">
                <form method="post" action="{{ route('iam.groups.save') }}" class="iam-add-row">@csrf
                    <label for="iam-group-name">Grup baru</label><input id="iam-group-name" name="name" placeholder="Nama Security Group" maxlength="80" required>
                    <label><input type="checkbox" name="active" value="1" checked> Aktif</label><button><i class="mw-icon icon-plus-lg"></i> Tambah grup</button>
                </form>
                <div class="iam-table-wrap"><table class="iam-table"><thead><tr><th>Security Group</th><th>Anggota</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
                @foreach($groups as $item)
                    <tr><td><strong>{{ $item->name }}</strong>@if($item->administrator)<small>Akses penuh</small>@endif</td>
                        <td>{{ $members->where('group_id', $item->id)->count() }}</td>
                        <td><span class="iam-badge {{ $item->active ? 'allow' : 'deny' }}">{{ $item->active ? 'AKTIF' : 'NONAKTIF' }}</span></td>
                        <td>@if($item->administrator)<span class="iam-muted"><i class="mw-icon icon-lock"></i> Terlindungi</span>@else<a href="{{ route('iam.access', ['group' => $item->id]) }}">Atur izin <i class="mw-icon icon-arrow-right"></i></a>@endif</td></tr>
                    @unless($item->administrator)
                    <tr class="iam-subrow"><td colspan="4"><details><summary>Ubah grup {{ $item->name }}</summary>
                        <form method="post" action="{{ route('iam.groups.save', $item->id) }}" class="iam-add-row">@csrf
                            <input name="name" value="{{ $item->name }}" maxlength="80" required>
                            <label><input type="checkbox" name="active" value="1" @checked($item->active)> Aktif</label><button>Simpan perubahan</button>
                        </form>
                    </details></td></tr>
                    @endunless
                @endforeach
                </tbody></table></div>
            </div>
        </section>
    @elseif($page === 'iam.access' && $group)
        <section class="iam-card">
            <div class="iam-card-head"><div><small>MENU SECURITY RULE</small><h2>Manajemen aturan akses</h2></div></div>
            <div class="iam-card-body">
                <form method="get" class="iam-filter"><label for="iam-group-select">Security Group</label>
                    <select id="iam-group-select" name="group" onchange="window.MyWealthyLoading && window.MyWealthyLoading.show(); this.form.submit()">@foreach($groups as $item)<option value="{{ $item->id }}" @selected($group->id === $item->id)>{{ $item->name }}</option>@endforeach</select>
                </form>
                <div class="iam-split">
                    <div class="iam-tree"><div class="iam-pane-title"><i class="mw-icon icon-diagram-3"></i> Menu Tree <span>{{ $menus->count() }}</span></div>
                        @foreach($menus as $menu)
                            <a href="{{ route('iam.access', ['group' => $group->id, 'menu' => $menu->id]) }}" @if($selectedMenu?->id === $menu->id) aria-current="true" @endif>
                                <i class="mw-icon icon-folder2-open"></i><span>{{ $menu->label }}<small>{{ $menu->route }}</small></span>
                                <b>{{ $actions[$menu->id]->filter(fn ($action) => $grants->get($action->id) === 'allow')->count() }}</b>
                            </a>
                        @endforeach
                    </div>
                    <div class="iam-detail">
                        @if($selectedMenu)
                            <div class="iam-pane-title"><i class="mw-icon icon-shield-check"></i> {{ $selectedMenu->label }}</div>
                            <p class="iam-muted">{{ $selectedMenu->route }} · Pilih izin grup untuk setiap aksi. Tolak mengalahkan izin dari grup lain.</p>
                            @if($group->administrator)
                                <div class="iam-empty">Administrator memiliki akses penuh. Aturan khusus tidak diperlukan.</div>
                            @else
                                <form method="post" action="{{ route('iam.access.update', $group->id) }}">
                                    @csrf @method('PUT')<input type="hidden" name="matrix" value="1"><input type="hidden" name="menu_id" value="{{ $selectedMenu->id }}">
                                    @foreach($actions[$selectedMenu->id] as $action)
                                        <div class="iam-rule-row"><div><strong>{{ $action->label }}</strong><small>{{ strtoupper($action->code) }} @unless($action->active) · Nonaktif @endunless</small></div>
                                            <div class="iam-choices"><label><input type="radio" name="rules[{{ $action->id }}]" value="inherit" @checked(!$grants->has($action->id))> Tidak diatur</label>
                                                <label><input type="radio" name="rules[{{ $action->id }}]" value="allow" @checked($grants->get($action->id) === 'allow')> Izinkan</label>
                                                <label><input type="radio" name="rules[{{ $action->id }}]" value="deny" @checked($grants->get($action->id) === 'deny')> Tolak</label></div>
                                            <span class="iam-badge {{ $grants->get($action->id) === 'allow' ? 'allow' : ($grants->get($action->id) === 'deny' ? 'deny' : 'neutral') }}">{{ strtoupper($grants->get($action->id) ?? 'DEFAULT') }}</span>
                                        </div>
                                    @endforeach
                                    <div class="iam-save-bar"><button>Simpan izin {{ $selectedMenu->label }}</button></div>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @elseif($page === 'iam.menus' || $page === 'iam.actions')
        <section class="iam-card">
            <div class="iam-card-head"><div><small>{{ $page === 'iam.menus' ? 'MENU MAINTENANCE' : 'BUTTON SECURITY ID' }}</small><h2>{{ $page === 'iam.menus' ? 'Manajemen menu' : 'Manajemen aksi menu' }}</h2></div></div>
            <div class="iam-card-body iam-split">
                <div class="iam-tree"><div class="iam-pane-title"><i class="mw-icon icon-diagram-3"></i> Menu Tree <span>{{ $menus->count() }}</span></div>
                    @foreach($menus as $menu)
                        <a href="{{ route($page, ['menu' => $menu->id]) }}" @if($selectedMenu?->id === $menu->id) aria-current="true" @endif><i class="mw-icon icon-folder2-open"></i><span>{{ $menu->label }}<small>{{ $menu->route }}</small></span><b>{{ $actions[$menu->id]->count() }}</b></a>
                    @endforeach
                </div>
                <div class="iam-detail">
                    @if($selectedMenu)
                        <div class="iam-pane-title"><i class="mw-icon {{ $page === 'iam.menus' ? 'icon-folder2-open' : 'icon-key' }}"></i> {{ $selectedMenu->label }}</div>
                        @if($page === 'iam.menus')
                            <form method="post" action="{{ route('iam.menus.update', $selectedMenu->id) }}" class="iam-detail-form">@csrf @method('PUT')
                                <label>Route <input value="{{ $selectedMenu->route }}" readonly></label>
                                <label>Nama menu <input name="label" value="{{ $selectedMenu->label }}" maxlength="60" required></label>
                                <label>Urutan <input type="number" name="position" min="0" max="9999" value="{{ $selectedMenu->position }}" required></label>
                                <label><input type="checkbox" name="active" value="1" @checked($selectedMenu->active)> Menu aktif</label>
                                <button>Simpan menu</button>
                            </form>
                        @else
                            @foreach($actions[$selectedMenu->id] as $action)
                                <form method="post" action="{{ route('iam.actions.update', $action->id) }}" class="iam-action-row">@csrf @method('PUT')
                                    <div><small>{{ strtoupper($action->code) }}</small><input name="label" value="{{ $action->label }}" maxlength="60" required></div>
                                    <label><input type="checkbox" name="active" value="1" @checked($action->active) @disabled($action->code === 'view')> Aktif</label>
                                    <button>Simpan</button>
                                </form>
                            @endforeach
                        @endif
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
