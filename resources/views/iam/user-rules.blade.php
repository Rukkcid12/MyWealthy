@extends('layouts.app')

@section('title', 'Izin Khusus Pengguna')

@section('content')
<div id="iam" class="iam-console">
    <div class="iam-heading">
        <div><div class="iam-title"><i class="mw-icon icon-shield-lock"></i> User Access Management</div>
            <h1>Izin khusus pengguna</h1>
            <p>Aturan akses langsung untuk {{ $user->name }}.</p></div>
        <span class="iam-heading-icon"><i class="mw-icon icon-person-lock"></i></span>
    </div>

    <nav class="iam-tabs" aria-label="Navigasi akses pengguna">
        <a href="{{ route('users.index') }}"><i class="mw-icon icon-arrow-left"></i> User Account</a>
        <a aria-current="page"><i class="mw-icon icon-person-lock"></i> {{ $user->name }}</a>
    </nav>
    @if(session('success')) <div class="iam-message" role="status"><i class="mw-icon icon-check-circle-fill"></i>{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="iam-message error" role="alert"><i class="mw-icon icon-exclamation-circle-fill"></i>{{ $errors->first() }}</div> @endif

    <section class="iam-card">
        <div class="iam-card-head"><div><small>USER SECURITY RULE</small><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p></div>
            <span class="iam-badge {{ $user->is_active ? 'allow' : 'deny' }}">{{ $user->is_active ? 'AKTIF' : 'NONAKTIF' }}</span></div>
        <div class="iam-card-body">
            <div class="iam-group-summary"><strong>Security Group</strong>
                @forelse($groups as $group)<span class="iam-chip">{{ $group }}</span>@empty<span class="iam-muted">Belum ada grup</span>@endforelse
            </div>
            <p class="iam-muted">Aturan Tolak dari pengguna atau grup selalu menang. Aksi lain membutuhkan izin Lihat.</p>
            <div class="iam-split">
                <div class="iam-tree"><div class="iam-pane-title"><i class="mw-icon icon-diagram-3"></i> Menu Tree <span>{{ $menus->count() }}</span></div>
                    @foreach($menus as $menu)
                        <a href="{{ route('iam.user-rules', ['user' => $user, 'menu' => $menu->id]) }}" @if($selectedMenu?->id === $menu->id) aria-current="true" @endif>
                            <i class="mw-icon icon-folder2-open"></i><span>{{ $menu->label }}<small>{{ $menu->route }}</small></span>
                            <b>{{ $actions[$menu->id]->filter(fn ($action) => $rules->has($action->id))->count() }}</b>
                        </a>
                    @endforeach
                </div>
                <div class="iam-detail">
                    @if($selectedMenu)
                        <div class="iam-pane-title"><i class="mw-icon icon-person-lock"></i> {{ $selectedMenu->label }}</div>
                        <p class="iam-muted">Atur izin khusus untuk menu ini. Ikuti grup berarti tidak ada aturan khusus.</p>
                        <form method="post" action="{{ route('iam.user-rules.update', $user) }}">
                            @csrf @method('PUT')<input type="hidden" name="menu_id" value="{{ $selectedMenu->id }}">
                            @foreach($actions[$selectedMenu->id] as $action)
                                <div class="iam-rule-row"><div><strong>{{ $action->label }}</strong><small>{{ strtoupper($action->code) }} @unless($action->active) · Nonaktif @endunless</small></div>
                                    <div class="iam-choices"><label><input type="radio" name="rules[{{ $action->id }}]" value="inherit" @checked(!$rules->has($action->id))> Ikuti grup</label>
                                        <label><input type="radio" name="rules[{{ $action->id }}]" value="allow" @checked($rules->get($action->id) === 'allow')> Izinkan</label>
                                        <label><input type="radio" name="rules[{{ $action->id }}]" value="deny" @checked($rules->get($action->id) === 'deny')> Tolak</label></div>
                                    <span class="iam-badge {{ $rules->get($action->id) === 'allow' ? 'allow' : ($rules->get($action->id) === 'deny' ? 'deny' : 'neutral') }}">{{ strtoupper($rules->get($action->id) ?? 'DEFAULT') }}</span>
                                </div>
                            @endforeach
                            <div class="iam-save-bar"><button>Simpan izin {{ $selectedMenu->label }}</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
