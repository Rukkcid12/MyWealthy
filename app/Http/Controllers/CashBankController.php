<?php

namespace App\Http\Controllers;

use App\Models\CashBank;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CashBankController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->get('q', ''));

        $cashbank = CashBank::query()
            ->with('user')
            ->when($keyword !== '', function ($qq) use ($keyword) {
                $qq->where(function ($sub) use ($keyword) {
                    $sub->where('bank_name', 'like', "%{$keyword}%")
                        ->orWhere('bank_id', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('bank_name')
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name', 'asc')->get(['id', 'name']);

        return view('cashbank.index', [
            'cashbank' => $cashbank,
            'q'        => $keyword,
            'users'    => $users,
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi Input (sesuai name di index.blade.php)
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_id'   => ['nullable', 'string', 'max:50'],
            'user_id'   => ['required', 'string', 'max:50'],
            'category'  => ['required', 'string', 'max:50'],
        ]);


        // 2. Tambahkan User ID (Karena di migration wajib diisi)
        $users = User::orderBy('name', 'asc')->get(['id', 'name']);

        //3. Dropdown User ID jika kosong
        if (empty($users['id'])) {
            $users['id'] = Auth::id();
        }

        // 4. Simpan
        CashBank::create($data);

        return back()->with('success', 'Data Cash/Bank berhasil ditambahkan.');
    }

    public function update(Request $request, CashBank $cashbank)
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_id'   => ['nullable', 'string', 'max:50'],
            'user_id'   => ['required', 'string', 'max:50'],
            'category'  => ['required', 'string', 'max:50'],
        ]);

        // Kita tidak update user_id agar tetap milik pembuat awal
        $cashbank->update($validated);

        return back()->with('success', 'Data Cash/Bank diperbarui.');
    }

    public function destroy(CashBank $cashbank)
    {
        if ($cashbank->incomes()->exists()) {
            return back()->withErrors('Gagal hapus: Cash/Bank ini sudah dipakai dalam transaksi pemasukan.');
        }

        $cashbank->delete();

        return back()->with('success', 'Cash/Bank dihapus.');
    }
}
