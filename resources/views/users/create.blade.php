@extends('layouts.app')
@section('title','Tambah akun')
@section('content')
<div id="iam" class="newAccount">
    <a href="{{ route('users.index') }}"><i class="mw-icon icon-arrow-left"></i> Daftar akun</a>
    <h1>Tambah akun · Langkah 1</h1>
    <p>Daftarkan pengguna lebih dulu. Setelah tersimpan, lanjutkan ke Master Bank dan tetapkan akun ini sebagai pemilik.</p>
    @if($errors->any())
        <div role="alert">{{ $errors->first() }} Masukkan kembali kata sandi sebelum menyimpan.</div>
    @endif
    <form method="post" action="{{ route('users.store') }}" id="newUser">
        @csrf
        <div>
            <section>
                <h2><i class="mw-icon icon-person"></i> Informasi akun</h2>
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off">
                @error('name')<small>{{ $message }}</small>@enderror
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off" placeholder="nama@email.com">
                @error('email')<small>{{ $message }}</small>@enderror
                <div class="pair">
                @foreach(['password'=>'Kata sandi','password_confirmation'=>'Konfirmasi kata sandi'] as $key=>$label)
                    <div>
                        <label for="{{ $key }}">{{ $label }}</label>
                        <div class="relative">
                            <input type="password" id="{{ $key }}" name="{{ $key }}" required minlength="8" autocomplete="new-password">
                            <button type="button" class="reveal" aria-label="Tampilkan {{ strtolower($label) }}" aria-pressed="false"><i class="mw-icon icon-eye"></i></button>
                        </div>
                    </div>
                @endforeach
                </div>
                <p>Minimal 8 karakter.</p>
            </section>
            <section>
                <details @if($errors->hasAny(['born_date','gender','province','regency','district','village','street','postal_code']) || old('province')) open @endif>
                    <summary>Data pribadi dan alamat <span>Opsional</span></summary>
                    <div class="pair">
                        <div><label for="born_date">Tanggal lahir</label><input id="born_date" type="date" name="born_date" max="{{ today()->toDateString() }}" value="{{ old('born_date') }}"></div>
                        <div><label for="gender">Jenis kelamin</label>
                            <select name="gender" id="gender">
                                <option value="">Belum diisi</option>
                                @foreach(['Laki-laki','Perempuan'] as $value)
                                    <option @selected(old('gender')===$value)>{{ $value }}</option>
                                @endforeach
                            </select>
                        </div>
                        @foreach(['province'=>'Provinsi','regency'=>'Kabupaten / Kota','district'=>'Kecamatan','village'=>'Desa / Kelurahan'] as $key=>$label)
                        <div>
                            <label for="{{ $key }}">{{ $label }}</label>
                            <select id="{{ $key }}" name="{{ $key }}" data-initial="{{ old($key) }}" @disabled($key!=='province')>
                                <option value="">Pilih wilayah</option>
                                @if($key==='province')
                                    @foreach($provinces as $province)
                                        <option value="{{ $province->id }}" @selected(old($key)==$province->id)>{{ $province->province_name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        @endforeach
                    </div>
                    <p id="areaMessage" aria-live="polite"></p>
                    <label for="street">Alamat jalan</label><input name="street" id="street" maxlength="255" value="{{ old('street') }}">
                    <label for="postal_code">Kode pos</label><input name="postal_code" id="postal_code" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" value="{{ old('postal_code') }}">
                </details>
            </section>
        </div>
        <div>
            <section>
                <h2><i class="mw-icon icon-shield-check"></i> Hak akses</h2>
                <label for="active">Status akun</label>
                <select id="active" name="active">
                    <option value="1" @selected(old('active','1')=='1')>Aktif</option>
                    <option value="0" @selected(old('active')==='0')>Nonaktif</option>
                </select>
                <h3>Grup keamanan</h3>
                <p>Pilih satu atau beberapa grup. Izin akan digabungkan.</p>
                @foreach($groups as $group)
                <label class="choice">
                    <input type="checkbox" name="groups[]" value="{{ $group->id }}" data-admin="{{ (int)$group->administrator }}" @checked(in_array($group->id,(array)old('groups',[])))>
                    {{ $group->name }}
                </label>
                @endforeach
                <div id="confirmAdmin" hidden>
                    <label class="choice"><input name="confirm_admin" type="checkbox" value="1"> Saya memberikan akses penuh, termasuk pengelolaan pengguna.</label>
                </div>
                <p id="groupNote" aria-live="polite">Tanpa grup, pengguna hanya dapat mengakses profilnya.</p>
                <a class="groupLink" href="{{ route('iam.groups') }}" target="_blank" rel="noopener">Kelola grup <i class="mw-icon icon-box-arrow-up-right"></i></a>
            </section>
            <div class="saveRow"><a href="{{ route('users.index') }}">Batal</a><button type="submit">Buat akun</button></div>
        </div>
    </form>
</div>
@endsection
