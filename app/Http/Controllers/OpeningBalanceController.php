<?php

namespace App\Http\Controllers;

use App\Models\OpeningBalance;
use App\Models\CashBank;
use App\Support\CurrentAmount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpeningBalanceController extends Controller
{

    public function index()
    {
        // 1. Ambil semua data CashBank untuk keperluan dropdown/input bank
        // Kita hanya mengambil kolom 'bank_name'
        $banks = CashBank::with('user:id,name')->orderBy('bank_name', 'asc')->get(['id', 'bank_name', 'bank_id', 'user_id']);

        // 3. Tampilkan view dan kirim data banks dan categories
        return view('saldo.awal.index', [
            'banks' => $banks,
        ]);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'bank_id'        => 'required|exists:cashbank,id',
            'opening_amount' => 'required|numeric|min:0',
            'effective_date' => 'required|date',
            'notes'          => 'nullable|string'
        ]);

        DB::transaction(function () use ($data) {
            $cashBank = CashBank::whereKey($data['bank_id'])->lockForUpdate()->firstOrFail();
            if (OpeningBalance::where('bank_id', $cashBank->id)->exists()) {
                throw ValidationException::withMessages(['bank_id' => 'Saldo awal untuk bank ini sudah pernah dibuat.']);
            }

            OpeningBalance::create([
                'bank_id'        => $cashBank->id,
                'user_id'        => $cashBank->user_id,
                'name'           => $cashBank->bank_name,
                'category'       => $cashBank->category === 'Tunai' ? 'Kas' : $cashBank->category,
                'opening_amount' => $data['opening_amount'],
                'current_amount' => $data['opening_amount'],
                'effective_date' => $data['effective_date'],
                'notes'          => $data['notes'] ?? '',
            ]);
        });

        return back()->with('status', 'Saldo awal berhasil ditambahkan!');
    }



    public function update(Request $request, OpeningBalance $openingBalance)
    {
        $data = $request->validate([
            'bank_id'        => ['required', 'string', 'max:150', Rule::unique('opening_balances', 'bank_id')->ignore($openingBalance->bank_id)],
        ]);

        $openingBalance->update($data);

        return back()->with('success', 'Opening Balance diperbarui.');
    }

    public function destroy(OpeningBalance $openingBalance)
    {

        $openingBalance->delete();

        return back()->with('success', 'Opening Balance dihapus.');
    }

    public function table(Request $request)
    {
        $keyword = trim((string) $request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);

        // Ambil data dengan eager loading relasi 'owner'
        $query = OpeningBalance::query()
            ->with('user') // WAJIB: Ambil nama user
            ->when($keyword !== '', function ($qq) use ($keyword) {
                $qq->where(function ($sub) use ($keyword) {
                    // Cari di kolom opening_balances.name (nama bank) atau category
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('category', 'like', "%{$keyword}%")
                        ->orWhere('notes', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('effective_date', 'desc')
            ->orderBy('id', 'desc');

        $data = $query->paginate($perPage);

        // Kembalikan dalam format JSON yang diharapkan oleh Alpine.js
        return response()->json($data);
    }
}
