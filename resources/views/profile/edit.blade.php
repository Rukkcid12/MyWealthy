@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <div id="iam" class="iam-console profile-console">
        <div class="iam-heading">
            <div>
                <div class="iam-title"><i class="mw-icon icon-person-circle"></i> MYWEALTHY</div>
                <h1>Profile</h1>
                <p>Kelola informasi, alamat, dan keamanan akun Anda.</p>
            </div>
            <span class="iam-heading-icon"><i class="mw-icon icon-person-badge"></i></span>
        </div>

        <section class="iam-card profile-summary">
            <div class="iam-card-head">
                <div class="profile-identity">
                    @if ($user->photo)
                        <img src="{{ asset('storage/' . $user->photo) . '?v=' . optional($user->updated_at)->timestamp }}"
                            alt="Foto profil {{ $user->name }}" class="profile-avatar">
                    @else
                        <span class="profile-avatar profile-avatar--placeholder" aria-hidden="true">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                    @endif
                    <div>
                        <small>AKUN SAYA</small>
                        <h2>{{ $user->name }}</h2>
                        <p>{{ $user->email }}</p>
                    </div>
                </div>

                <form id="quickPhotoForm" method="post" action="{{ route('profile.update') }}"
                    enctype="multipart/form-data" class="profile-photo-form">
                    @csrf
                    @method('patch')
                    <input id="quickPhotoInput" type="file" name="photo"
                        accept="image/png,image/jpeg,image/jpg,image/webp" class="hidden">
                    <button type="button" id="choosePhotoBtn" class="primary">
                        <i class="mw-icon icon-camera"></i> Ganti foto
                    </button>
                </form>
            </div>
        </section>

        <nav class="iam-tabs profile-tabs" aria-label="Pengaturan profil">
            <a id="profile-tab-general" href="#panel-general" data-tab="general" role="tab" aria-controls="panel-general"
                aria-selected="true" aria-current="page"><i class="mw-icon icon-person"></i> Informasi umum</a>
            <a id="profile-tab-address" href="#panel-address" data-tab="address" role="tab" aria-controls="panel-address"
                aria-selected="false"><i class="mw-icon icon-geo-alt"></i> Alamat</a>
            <a id="profile-tab-security" href="#panel-security" data-tab="security" role="tab" aria-controls="panel-security"
                aria-selected="false"><i class="mw-icon icon-shield-lock"></i> Keamanan</a>
            <a id="profile-tab-danger" href="#panel-danger" data-tab="danger" role="tab" aria-controls="panel-danger"
                aria-selected="false"><i class="mw-icon icon-person-x"></i> Nonaktifkan akun</a>
        </nav>

        @if (session('status') === 'profile-updated')
            <div class="iam-message" role="status"><i class="mw-icon icon-check-circle-fill"></i>Profil berhasil diperbarui.</div>
        @endif
        @if ($errors->any())
            <div class="iam-message error" role="alert"><i class="mw-icon icon-exclamation-circle-fill"></i>{{ $errors->first() }}</div>
        @endif

        <div id="profilePanels" class="profile-panels">
            <div id="panel-general" role="tabpanel" aria-labelledby="profile-tab-general">
                @include('profile.partials.Form-General-Information-form')
            </div>

            <div id="panel-address" role="tabpanel" aria-labelledby="profile-tab-address" hidden>
                @include('profile.partials.Form-Address-Information-form')
            </div>

            <div id="panel-security" role="tabpanel" aria-labelledby="profile-tab-security" hidden>
                @include('profile.partials.update-password-form')
            </div>

            <div id="panel-danger" role="tabpanel" aria-labelledby="profile-tab-danger" hidden>
                @unless (request()->attributes->get('menuAccess')->admin)
                    @include('profile.partials.deactivate-user-form')
                @else
                    <section class="iam-card">
                        <div class="iam-card-body">Akun administrator tidak dapat dinonaktifkan dari profil.</div>
                    </section>
                @endunless
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabs = document.querySelectorAll('.profile-tabs [data-tab]');
            const panels = {
                general: document.getElementById('panel-general'),
                address: document.getElementById('panel-address'),
                security: document.getElementById('panel-security'),
                danger: document.getElementById('panel-danger'),
            };

            function activate(name) {
                Object.entries(panels).forEach(([key, panel]) => {
                    panel.hidden = key !== name;
                });

                tabs.forEach(tab => {
                    const active = tab.dataset.tab === name;
                    tab.setAttribute('aria-selected', String(active));
                    if (active) tab.setAttribute('aria-current', 'page');
                    else tab.removeAttribute('aria-current');
                });
            }

            tabs.forEach(tab => tab.addEventListener('click', event => {
                event.preventDefault();
                activate(tab.dataset.tab);
            }));

            activate('general');
        });
    </script>
@endpush
