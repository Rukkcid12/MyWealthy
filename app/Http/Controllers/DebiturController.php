<?php

namespace App\Http\Controllers;

use App\Models\Debitur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DebiturController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $debitur = Debitur::query()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('debitur.index', [
            'debitur' => $debitur,
            'q'     => $q,
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi Input, TAMBAH field 'relation'
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['nullable', 'string', 'max:100'],
            'phone'    => ['nullable', 'string', 'max:50'],
            'relation' => ['required', 'string', 'max:50'],
            'notes'    => ['nullable', 'string'],
        ]);

        // 2. Tambahkan User ID
        $data['user_id'] = Auth::id();

        // 3. Simpan
        Debitur::create($data);

        return back()->with('success', 'Data Debitur berhasil ditambahkan.');
    }

    public function update(Request $request, Debitur $debitur)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'phone'    => ['nullable', 'string', 'max:50'],
            'email'    => ['nullable', 'string', 'max:100'],
            'relation' => ['required', 'string', 'max:50'],
            'notes'    => ['nullable', 'string'],
        ]);

        $debitur->update($validated);

        return back()->with('success', 'Data Debitur diperbarui.');
    }

    public function destroy(Debitur $debitur)
    {
        if ($debitur->incomes()->exists()) {
            return back()->withErrors('Gagal hapus: Debitur ini sudah dipakai dalam transaksi pemasukan.');
        }
        $debitur->delete();
        return back()->with('success', 'Data Debitur dihapus.');
    }
}
