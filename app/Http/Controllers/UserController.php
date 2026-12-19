<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Province;
use App\Models\Regency;
use App\Models\District;
use App\Models\Village;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // 1. Tampilkan Form
    public function create()
    {
        // Ambil semua provinsi untuk dropdown pertama
        $provinces = Province::all();
        return view('users.create', compact('provinces'));
    }

    // 2. API untuk AJAX (Dipanggil JavaScript)
    public function getRegencies($province_id)
    {
        $data = Regency::where('province_id', $province_id)->get();
        return response()->json($data);
    }

    public function getDistricts($regency_id)
    {
        $data = District::where('regency_id', $regency_id)->get();
        return response()->json($data);
    }

    public function getVillages($district_id)
    {
        $data = Village::where('district_id', $district_id)->get();
        return response()->json($data);
    }

    // 3. Simpan Data User
    public function store(Request $request)
    {
        // VALIDASI
        $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|email|max:255|unique:users',
            'password'  => 'required|string|min:8',
            'born_date' => 'required|date',   // Pastikan di View name="born_date"
            'gender'    => 'required|string',

            // Validasi Alamat
            'province'  => 'required',
            'regency'   => 'required',
            'district'  => 'required',
            'village'   => 'required',
        ]);

        // AMBIL NAMA WILAYAH DARI ID
        // Menggunakan ?-> agar tidak error jika data kosong
        // Sesuaikan properti ini dengan nama kolom di tabel master wilayah Anda
        $provinceName = Province::find($request->province)?->province_name ?? $request->province;
        $regencyName  = Regency::find($request->regency)?->regency_name   ?? $request->regency;

        // Cek Model District & Village Anda, jika pakai 'name', gunakan ->name
        // Jika pakai 'district_name', ganti code di bawah ini
        $districtName = District::find($request->district)?->name ?? $request->district;
        $villageName  = Village::find($request->village)?->name   ?? $request->village;

        // SIMPAN KE DATABASE
        User::create([
            'name'        => $request->name,
            'email'       => $request->email,
            'password'    => Hash::make($request->password),
            'gender'      => $request->gender,
            'born_date'   => $request->born_date, // Nama kolom DB: born_date

            // Simpan Nama Wilayah (String)
            'province'    => $provinceName,
            'regency'     => $regencyName,
            'district'    => $districtName,
            'village'     => $villageName,

            'street'      => $request->street,
            'postal_code' => $request->postal_code,
        ]);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan');
    }

    public function index()
    {
        $users = User::latest()->paginate(10);
        return view('users.index', compact('users'));
    }

    /**
     * MENAMPILKAN HALAMAN EDIT
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $provinces = Province::all();

        // --- LOGIKA REVERSE LOOKUP ---
        // Karena di database user yang disimpan adalah "NAMA" (contoh: JAWA TIMUR),
        // tapi dropdown butuh "ID" (contoh: 35), kita harus cari ID-nya dulu.

        $selectedProvinceId = Province::where('province_name', $user->province)->value('id');
        $selectedRegencyId  = Regency::where('regency_name', $user->regency)->value('id');

        // Asumsi model District & Village kolomnya 'name', sesuaikan jika beda
        $selectedDistrictId = District::where('district_name', $user->district)->value('id');
        $selectedVillageId  = Village::where('village_name', $user->village)->value('id');

        return view('users.edit', compact(
            'user',
            'provinces',
            'selectedProvinceId',
            'selectedRegencyId',
            'selectedDistrictId',
            'selectedVillageId'
        ));
    }

    /**
     * MENYIMPAN PERUBAHAN (UPDATE)
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // 1. Validasi
        $request->validate([
            'name'      => 'required|string|max:255',
            // Email harus unique TAPI kecualikan user ini sendiri (ignore)
            'email'     => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'born_date' => 'required|date',
            'gender'    => 'required|string',

            // Alamat (boleh nullable jika tidak diubah, tp sebaiknya required)
            'province'  => 'required',
            'regency'   => 'required',
            'district'  => 'required',
            'village'   => 'required',
        ]);

        // 2. Logika Update Password (Hanya jika diisi)
        $dataToUpdate = [
            'name'      => $request->name,
            'email'     => $request->email,
            'gender'    => $request->gender,
            'born_date' => $request->born_date,
            'street'    => $request->street,
            'postal_code' => $request->postal_code,
        ];

        if ($request->filled('password')) {
            $dataToUpdate['password'] = Hash::make($request->password);
        }

        // 3. Logika Update Wilayah (Cari Nama dari ID yang dikirim form)
        // Menggunakan ?-> agar aman jika data tidak ditemukan
        $dataToUpdate['province'] = Province::find($request->province)?->province_name ?? $request->province;
        $dataToUpdate['regency']  = Regency::find($request->regency)?->regency_name   ?? $request->regency;
        $dataToUpdate['district'] = District::find($request->district)?->name ?? $request->district;
        $dataToUpdate['village']  = Village::find($request->village)?->name   ?? $request->village;

        // 4. Eksekusi Update
        $user->update($dataToUpdate);

        return redirect()->route('users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    /**
     * MENGHAPUS DATA (DESTROY)
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Opsional: Cek apakah user ini memiliki data terkait di tabel lain sebelum hapus
        // if ($user->openingBalances()->exists()) { return back()->withErrors('User tidak bisa dihapus karena punya data saldo.'); }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }
}
