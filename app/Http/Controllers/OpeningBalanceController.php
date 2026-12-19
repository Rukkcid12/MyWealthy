<?php

namespace App\Http\Controllers;

use App\Models\OpeningBalance;
use App\Models\CashBank;
use App\Support\CurrentAmount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpeningBalanceController extends Controller
{

    public function index()
    {
        // 1. Ambil semua data CashBank untuk keperluan dropdown/input bank
        // Kita hanya mengambil kolom 'bank_name'
        $banks = CashBank::orderBy('bank_name', 'asc')->get(['id', 'bank_name']);

        // 2. Tentukan kategori yang tersedia untuk Saldo Awal
        // (Asumsi categories diambil dari sumber lain, di sini kita hardcode sementara)
        $categories = ['Kas', 'Bank', 'E-Wallet'];

        // 3. Tampilkan view dan kirim data banks dan categories
        return view('saldo.awal.index', [
            'banks' => $banks,
            'categories' => $categories,
        ]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'bank_id'        => 'required|exists:cashbank,id',
            'category'       => 'required',
            'opening_amount' => 'required|numeric',
            'effective_date' => 'required|date',
            'notes'          => 'nullable|string'
        ]);

        // === CEK DUPLIKASI OPENING BALANCE ===
        $existing = OpeningBalance::where('bank_id', $request->bank_id)->first();

        if ($existing) {
            return back()
                ->withErrors(['bank_id' => 'Opening balance untuk bank ini sudah pernah dibuat.'])
                ->withInput();
        }

        // Ambil data bank
        $cashBank = CashBank::findOrFail($request->bank_id);

        // User ID diambil dari CashBank (bukan Auth)
        $userId = $cashBank->user_id;

        OpeningBalance::create([
            'bank_id'        => $request->bank_id,
            'user_id'        => $userId,
            'name'           => $cashBank->bank_name,
            'category'       => $request->category,
            'opening_amount' => $request->opening_amount,
            'current_amount' => $request->opening_amount,
            'effective_date' => $request->effective_date,
            'notes'          => $request->notes,
        ]);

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
