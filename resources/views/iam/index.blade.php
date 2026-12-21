@extends('layouts.app')
@php
$tabs = ['users.index'=>'User Account','iam.groups'=>'User Security Group','iam.menus'=>'Menu Maintenance','iam.access'=>'Menu Access Management','iam.actions'=>'Action Menu Maintenance'];
$help = [
'users.index'=>'Pilih satu atau beberapa grup untuk setiap akun. Izin dari semua grup aktif akan digabung.',
'iam.groups'=>'Nonaktifkan grup untuk menghentikan izinnya tanpa menghapus anggota.',
'iam.menus'=>'Atur nama dan urutan menu dalam tiap bagian sidebar. Menu nonaktif ditutup untuk grup biasa.',
'iam.access'=>'Pilih grup lalu centang izin yang diberikan. Setiap aksi memerlukan izin lihat.',
'iam.actions'=>'Ubah nama dan status aksi yang terhubung ke aplikasi. Untuk menutup akses lihat, nonaktifkan menunya.'
];
@endphp
@section('title',$tabs[$page])
@section('content')
<div id="iam">
    <div class="iam-title"><i class="bi bi-shield-lock"></i> Administrasi akses</div>
    <h1>{{ $tabs[$page] }}</h1>
    <p>{{ $help[$page] }}</p>
    <nav>@foreach($tabs as $url=>$title)
        <a href="{{ route($url) }}" @if($page===$url) aria-current="page" @endif>{{ $title }}</a>
    @endforeach</nav>
    @if(session('success')) <div role="status">{{ session('success') }}</div> @endif
    @if($errors->any()) <div role="alert">{{ $errors->first() }}</div> @endif
    @if($page==='users.index')
        <header><strong>{{ $users->total() }} akun</strong><a class="primary" href="{{ route('users.create') }}">+ Tambah akun</a></header>
        @foreach($users as $account)
        <section>
            <header>
                <div><strong>{{ $account->name }}</strong> @if($account->is(auth()->user())) · Anda @endif
                <p>{{ $account->email }}</p></div>
                <span class="{{ $account->is_active?'enabled':'' }}">{{ $account->is_active?'Aktif':'Nonaktif' }}</span>
                <a href="{{ route('users.edit',$account) }}">Edit profil</a>
            </header>
            <form method="post" action="{{ route('iam.membership',$account) }}">
                @csrf @method('PUT')
                <fieldset @disabled($account->is(auth()->user()))>
                    <legend>Grup keamanan</legend>
                    @foreach($groups as $item)
                        <label><input type="checkbox" name="groups[]" value="{{ $item->id }}" @checked($members->where('user_id',$account->id)->contains('group_id',$item->id))>{{ $item->name }}{{ $item->active?'':' (nonaktif)' }}</label>
                    @endforeach
                    <label><input type="checkbox" name="active" value="1" @checked($account->is_active)>Akun aktif</label>
                    @unless($account->is(auth()->user()))<button>Simpan akses</button>@endunless
                </fieldset>
            </form>
        </section>
        @endforeach
        {{ $users->links() }}
    @elseif($page==='iam.groups')
        <section>
            <form class="entry" method="post" action="{{ route('iam.groups.save') }}">
                @csrf
                <input aria-label="Nama grup baru" name="name" placeholder="Nama grup baru" required maxlength="80">
                <label><input type="checkbox" name="active" value="1" checked>Aktif</label>
                <button>Tambah grup</button>
            </form>
        </section>
        <section>
        @foreach($groups as $item)
            <form class="entry" method="post" action="{{ route('iam.groups.save',$item->id) }}">
                @csrf
                <input name="name" aria-label="Nama grup" value="{{ $item->name }}" required maxlength="80" @readonly($item->administrator)>
                <p>{{ $members->where('group_id',$item->id)->count() }} anggota</p>
                @if($item->administrator)
                    <strong><i class="bi bi-lock"></i> Akses penuh</strong>
                @else
                    <label><input type="checkbox" name="active" value="1" @checked($item->active)>Aktif</label>
                    <a href="{{ route('iam.access',['group'=>$item->id]) }}">Atur izin</a><button>Simpan</button>
                @endif
            </form>
        @endforeach
        </section>
    @elseif($page==='iam.access' && $group)
        <form method="get">
            <label>Grup keamanan
            <select name="group" onchange="this.form.submit()">
                @foreach($groups as $item)
                    <option value="{{ $item->id }}" @selected($group->id===$item->id)>{{ $item->name }}{{ $item->active?'':' (nonaktif)' }}</option>
                @endforeach
            </select></label>
            <a href="{{ route('iam.groups') }}">Kelola grup</a>
        </form>
        <section>
        @if($group->administrator)
            Administrator memiliki akses penuh. <a href="{{ route('iam.groups') }}">Buat grup lain</a> untuk mengatur izin terbatas.
        @else
            <form method="post" action="{{ route('iam.access.update',$group->id) }}">
                @csrf @method('PUT')
                <input name="matrix" value="1" type="hidden">
                <header><strong>{{ $group->name }}</strong><button>Simpan izin</button></header>
                @foreach($menus as $menu)
                    <div class="entry matrix">
                        <strong>{{ $menu->label }}{{ $menu->active?'':' (nonaktif)' }}</strong>
                        @foreach($actions[$menu->id] as $action)
                            <label title="{{ $action->code }}"><input type="checkbox" name="actions[]" value="{{ $action->id }}" data-action="{{ $action->code }}" @checked($grants->contains($action->id))>{{ $action->label }}{{ $action->active?'':' (nonaktif)' }}</label>
                        @endforeach
                    </div>
                @endforeach
                <button>Simpan izin</button>
            </form>
            <script>
            document.querySelectorAll('.matrix').forEach(row=>row.addEventListener('change',({target})=>{
                const view=row.querySelector('[data-action="view"]');
                if(target.checked) view.checked=true;
                else if(target===view) row.querySelectorAll('input').forEach(input=>input.checked=false);
            }));
            </script>
        @endif
        </section>
    @elseif($page==='iam.menus' || $page==='iam.actions')
        <section>
        @foreach($menus as $menu)
            @if($page==='iam.menus')
                <form class="entry" method="post" action="{{ route('iam.menus.update',$menu->id) }}">
                    @csrf @method('PUT')
                    <small>{{ $menu->route }}</small>
                    <input aria-label="Nama menu" name="label" value="{{ $menu->label }}" maxlength="60" required>
                    <label>Urutan <input type="number" min="0" max="9999" name="position" value="{{ $menu->position }}" required></label>
                    <label><input type="checkbox" name="active" value="1" @checked($menu->active)>Aktif</label>
                    <button>Simpan</button>
                </form>
            @else
                <details>
                    <summary>{{ $menu->label }} · {{ $actions[$menu->id]->count() }} aksi</summary>
                    @foreach($actions[$menu->id] as $action)
                    <form class="entry" method="post" action="{{ route('iam.actions.update',$action->id) }}">
                        @csrf @method('PUT')
                        <small>{{ $action->code }}</small>
                        <input name="label" aria-label="Nama aksi" value="{{ $action->label }}" maxlength="60" required>
                        <label><input type="checkbox" name="active" value="1" @checked($action->active) @disabled($action->code==='view')>Aktif</label>
                        <button>Simpan</button>
                    </form>
                    @endforeach
                </details>
            @endif
        @endforeach
        </section>
    @endif
</div>
@endsection
