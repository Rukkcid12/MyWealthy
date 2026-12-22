<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Province;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    // 1. Tampilkan Form
    public function create()
    {
        // Ambil semua provinsi untuk dropdown pertama
        $provinces = Province::orderBy('province_name')->get();
        $groups = DB::table('iam_groups')->where('active', true)->orderBy('administrator')->orderBy('name')->get();

        return view('users.create', compact('provinces', 'groups'));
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

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['bail', 'required', 'string', 'email', 'max:255', function ($attribute, $value, $fail) {
                if (User::whereRaw('LOWER(email) = ?', [mb_strtolower($value)])->exists()) {
                    $fail('Email ini sudah digunakan. Pilih email lain.');
                }
            }],
            'password' => 'required|string|min:8|confirmed',
            'active' => 'required|boolean',
            'groups' => 'sometimes|array',
            'groups.*' => ['integer', 'distinct', Rule::exists('iam_groups', 'id')->where('active', true)],
            'born_date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'gender' => 'nullable|in:Laki-laki,Perempuan',
            'province' => 'nullable|integer|exists:provinces,id',
            'regency' => 'nullable|integer',
            'district' => 'nullable|integer',
            'village' => 'nullable|integer',
            'street' => 'nullable|string|max:255',
            'postal_code' => 'nullable|digits:5',
        ], [
            'required' => ':attribute wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
            'groups.*.exists' => 'Grup sudah tidak aktif atau tidak ditemukan.',
            'born_date.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'postal_code.digits' => 'Kode pos harus terdiri dari 5 angka.',
        ], ['name' => 'Nama lengkap', 'password' => 'Kata sandi', 'email' => 'Email']);

        $address = [];
        $parent = null;
        foreach (['province' => Province::class, 'regency' => Regency::class, 'district' => District::class, 'village' => Village::class] as $field => $model) {
            $id = $data[$field] ?? null;
            $address[$field] = null;
            if ($id !== null) {
                $query = $model::whereKey($id);
                if ($parent) {
                    $query->where($parent.'_id', $data[$parent] ?? null);
                }
                $address[$field] = $query->value($field.'_name');
                if (! $address[$field]) {
                    throw ValidationException::withMessages([$field => 'Wilayah tidak sesuai. Pilih kembali dari daftar.']);
                }
            }
            $parent = $field;
        }

        $user = DB::transaction(function () use ($data, $address, $request) {
            $ids = $data['groups'] ?? [];
            $groups = DB::table('iam_groups')->whereIn('id', $ids)->where('active', true)->lockForUpdate()->get();
            if (count($ids) !== $groups->count()) {
                throw ValidationException::withMessages(['groups' => 'Periksa kembali grup yang dipilih.']);
            }
            if ($groups->contains('administrator', 1) && ! $request->boolean('confirm_admin')) {
                throw ValidationException::withMessages(['confirm_admin' => 'Konfirmasikan pemberian akses penuh.']);
            }
            $user = new User($address + Arr::only($data, ['name', 'email', 'password', 'born_date', 'gender', 'street', 'postal_code']));
            $user->is_active = $request->boolean('active');
            $user->save();
            foreach ($groups as $group) {
                DB::table('iam_members')->insert(['group_id' => $group->id, 'user_id' => $user->id]);
            }

            return $user;
        });

        if ($request->attributes->get('menuAccess')?->allows('cashbank.store')) {
            return redirect()->route('cashbank.index', ['user_id' => $user->id])
                ->with('status', 'Akun '.$data['name'].' berhasil dibuat. Lanjutkan dengan membuat master bank untuk akun ini.');
        }

        return redirect()->route('users.index')->with('success', 'Akun '.$data['name'].' berhasil dibuat.');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $provinces = Province::all();

        // --- LOGIKA REVERSE LOOKUP ---
        // Karena di database user yang disimpan adalah "NAMA" (contoh: JAWA TIMUR),
        // tapi dropdown butuh "ID" (contoh: 35), kita harus cari ID-nya dulu.

        $selectedProvinceId = Province::where('province_name', $user->province)->value('id');
        $selectedRegencyId = Regency::where('regency_name', $user->regency)->value('id');

        // Asumsi model District & Village kolomnya 'name', sesuaikan jika beda
        $selectedDistrictId = District::where('district_name', $user->district)->value('id');
        $selectedVillageId = Village::where('village_name', $user->village)->value('id');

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
            'name' => 'required|string|max:255',
            'password' => 'nullable|string|min:8',
            // Email harus unique TAPI kecualikan user ini sendiri (ignore)
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'born_date' => 'nullable|date|before_or_equal:today',
            'gender' => 'nullable|string',

            // Alamat (boleh nullable jika tidak diubah, tp sebaiknya required)
            'province' => 'nullable|integer',
            'regency' => 'nullable|integer',
            'district' => 'nullable|integer',
            'village' => 'nullable|integer',
        ]);

        // 2. Logika Update Password (Hanya jika diisi)
        $dataToUpdate = [
            'name' => $request->name,
            'email' => $request->email,
            'gender' => $request->gender,
            'born_date' => $request->born_date,
            'street' => $request->street,
            'postal_code' => $request->postal_code,
        ];

        if ($request->filled('password')) {
            $dataToUpdate['password'] = Hash::make($request->password);
        }

        // 3. Logika Update Wilayah (Cari Nama dari ID yang dikirim form)
        // Menggunakan ?-> agar aman jika data tidak ditemukan
        $dataToUpdate['province'] = Province::find($request->province)?->province_name ?? $request->province;
        $dataToUpdate['regency'] = Regency::find($request->regency)?->regency_name ?? $request->regency;
        $dataToUpdate['district'] = District::find($request->district)?->district_name ?? $request->district;
        $dataToUpdate['village'] = Village::find($request->village)?->village_name ?? $request->village;

        // 4. Eksekusi Update
        $user->update($dataToUpdate);

        return redirect()->route('users.index')->with('success', 'Data user berhasil diperbarui.');
    }
}
