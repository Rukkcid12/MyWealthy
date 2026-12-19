<?php

namespace App\Http\Controllers;

use App\Models\IncomeType;
use Illuminate\Http\Request;
// Hapus 'use Auth' karena tidak lagi digunakan
// use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule; // Tambahkan Rule untuk validasi

class IncomeTypeController extends Controller
{
    // --- PERUBAHAN: Hapus constructor yang memanggil authorizeResource ---
    // public function __construct()
    // {
    //     $this->authorizeResource(IncomeType::class, 'income_type');
    // }

    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        // --- PERUBAHAN: Hapus filter ->where('user_id', Auth::id()) ---
        $incomeTypes = IncomeType::query()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pemasukan.jenis.index', [
            'incomeTypes' => $incomeTypes,
            'q'     => $q,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // --- PERUBAHAN: Buat validasi unique ke seluruh tabel ---
            'name'        => ['required', 'string', 'max:150', Rule::unique('income_types', 'name')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        // --- PERUBAHAN: Hapus penambahan 'user_id' ---
        // $data['user_id'] = Auth::id();
        IncomeType::create($data);

        return back()->with('success', 'Jenis pemasukan ditambahkan.');
    }

    // --- PERUBAHAN: Ubah nama parameter agar konsisten dengan route (income_type) ---
    public function update(Request $request, IncomeType $income_type)
    {
        $data = $request->validate([
             // --- PERUBAHAN: Sesuaikan validasi unique untuk update ---
            'name'        => ['required', 'string', 'max:150', Rule::unique('income_types', 'name')->ignore($income_type->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        // --- PERUBAHAN: Hapus logika klaim owner ---
        // if (is_null($income_type->user_id)) { ... }

        $income_type->update($data);

        return back()->with('success', 'Jenis pemasukan diperbarui.');
    }

    public function destroy(IncomeType $income_type)
    {
        // --- PERUBAHAN: Hapus otorisasi jika tidak diperlukan lagi ---
        // $this->authorize('delete', $income_type);

        // Tambahkan validasi agar tidak bisa dihapus jika sudah terpakai
        if ($income_type->has('incomes') && $income_type->incomes()->count() > 0) {
            return back()->withErrors('Jenis pemasukan tidak dapat dihapus karena sudah digunakan dalam transaksi.');
        }
        
        $income_type->delete();

        return back()->with('success', 'Jenis pemasukan dihapus.');
    }
}