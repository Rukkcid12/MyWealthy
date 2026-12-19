<?php

namespace App\Http\Controllers;

use App\Models\Creditur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CrediturController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $creditur = Creditur::query()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('creditur.index', [
            'creditur' => $creditur,
            'q'     => $q,
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi Input (sesuai name di index.blade.php)
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['nullable', 'string', 'max:100'],
            'phone'     => ['nullable', 'string', 'max:50'],
            'relation'  => ['nullable', 'string', 'max:100'],
            'notes'     => ['nullable', 'string', 'max:100'],
        ]);

        // 2. Tambahkan User ID (Karena di migration wajib diisi)
        $data['user_id'] = Auth::id();

        // 3. Simpan
        Creditur::create($data);

        return back()->with('success', 'Data Creditur berhasil ditambahkan.');
    }

    public function update(Request $request, Creditur $creditur)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'phone'    => ['nullable', 'string', 'max:50'],
            'email'    => ['nullable', 'string', 'max:100'],
            'relation' => ['required', 'string', 'max:50'],
            'notes'    => ['nullable', 'string'],
        ]);

        // Kita tidak update user_id agar tetap milik pembuat awal
        $creditur->update($validated);

        return back()->with('success', 'Data Creditur diperbarui.');
    }

    public function destroy(Creditur $creditur)
    {
        if ($creditur->incomes()->exists()) {
            return back()->withErrors('Gagal hapus: Creditur ini sudah dipakai dalam transaksi pemasukan.');
        }

        $creditur->delete();

        return back()->with('success', 'Cash/Bank dihapus.');
    }
}
