<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage; // <-- ditambahkan: untuk operasi file storage
use Illuminate\View\View;
use App\Models\Province;

class ProfileController extends Controller
{
    /**
     * Tampilkan form profil user.
     * Kita teruskan object user ke view agar bisa dipakai menampilkan foto & data lain.
     */
    public function edit(Request $request): View
    {
        $provinces = Province::orderBy('name')->get(['id', 'name']); // ambil daftar provinsi

        return view('profile.edit', [
            'user' => $request->user(),
            'provinces' => $provinces, // kirim ke view
        ]);
    }


    /**
     * Update informasi profil user + (opsional) upload foto profil.
     *
     * Kenapa tambah logic di sini?
     * - Route 'profile.update' milik Breeze diarahkan ke method ini.
     * - Di sinilah tempat yang tepat untuk menggabungkan validasi data profil
     *   (nama/email) dengan validasi & penyimpanan file foto.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // 1) Ambil instance user yang sedang login
        $user = $request->user();

        // 2) Isi field dasar (name, email) dari hasil validasi ProfileUpdateRequest
        $user->fill($request->validated());

        // 3) Jika email berubah, wajib verifikasi ulang
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // 4) Validasi tambahan khusus untuk file foto (opsional)
        //    Kita taruh di sini agar tetap bisa memakai ProfileUpdateRequest untuk field lain.
        if ($request->hasFile('photo')) {
            $request->validate([
                'photo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], // max 2MB
            ]);

            // 4.a) Hapus foto lama (jika ada) supaya storage tidak menumpuk
            if ($user->photo && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }

            // 4.b) Simpan file baru ke storage/app/public/profile/
            //      Dengan disk 'public', file bisa diakses via URL /storage/...
            $path = $request->file('photo')->store('profile', 'public');

            // 4.c) Simpan path relatif (contoh: "profile/abcd123.jpg") ke kolom 'photo'
            $user->photo = $path;
        }

        // 5) Simpan perubahan user (nama/email + path foto jika ada)
        $user->save();

        // 6) Kembali ke halaman edit dengan flash status
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Hapus akun user (bawaan Breeze).
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Validasi password konfirmasi sebelum hapus akun
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // (Opsional) Hapus foto profil user dari storage saat akun dihapus
        if ($user->photo && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
