<?php

namespace App\Http\Controllers;

use App\Models\OpeningBalance;
use App\Models\BalanceAdjustment;
use App\Support\CurrentAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;



class BalanceAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $balances = OpeningBalance::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'current_amount']);

        // (opsional) data riwayat penyesuaian untuk tabel bawah (jika dipakai)
        $search = $request->query('search');
        $adjustments = BalanceAdjustment::query()
            ->whereHas('openingBalance', fn($q) => $q->where('user_id', $user->id))
            ->with('openingBalance:id,name,user_id')
            ->when($search, function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('openingBalance', fn($qq) => $qq->where('name', 'like', "%{$search}%"));
            })
            ->orderBy('adjustment_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('saldo.penyesuaian.index', compact('balances', 'adjustments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'opening_balance_id' => ['required', 'exists:opening_balances,id'],
            'adjustment_date'    => ['required', 'date'],
            'formatted_amount'             => ['required'],
            'reason'             => ['required', 'string', 'max:255'],
            'direction'          => ['required', 'in:plus,minus'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);
        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['amount' => 'Jumlah harus lebih dari 0.']);
        }

        DB::transaction(function () use ($validated, $amount) {
            
            $ob = OpeningBalance::findOrFail($validated['opening_balance_id']);
            // Simpan record penyesuaian
            BalanceAdjustment::create([
                'opening_balance_id' => $ob->id,
                'user_id'            => Auth::id(),
                'bank_id'            => $ob->bank_id,
                'adjustment_date'    => $validated['adjustment_date'],
                'amount'             => $amount,
                'reason'             => $validated['reason'] ?? null,
                'direction'          => $validated['direction'],
            ]);
        });
        return back()->with('success', 'Penyesuaian saldo berhasil disimpan.');
    }

    /**
     * Membersihkan string jumlah yang diformat dari frontend (IDR: titik sebagai ribuan, koma sebagai desimal)
     * menjadi float standar PHP (menggunakan titik sebagai desimal).
     */
    private function normalizeAmount(string $formattedAmount): float
    {
        // 1. Hapus semua titik (pemisah ribuan)
        $cleaned = str_replace('.', '', $formattedAmount);

        // 2. Ganti koma (desimal IDR) menjadi titik (desimal PHP/DB)
        $cleaned = str_replace(',', '.', $cleaned);

        // 3. Konversi ke float
        return (float) $cleaned;
    }

    public function historyAll(Request $request)
    {
        $keyword = trim((string) $request->get('search', ''));
        $perPage = (int) $request->get('per_page', 10);
        $user = Auth::user();

        // Ambil data penyesuaian, eager load relasi openingBalance (yang sudah ada)
        $query = BalanceAdjustment::query()
            ->whereHas('openingBalance', fn($q) => $q->where('user_id', $user->id))
            ->with(['openingBalance.user'])
            ->when($keyword !== '', function ($qq) use ($keyword) {
                $qq->where('reason', 'like', "%{$keyword}%")
                    ->orWhereHas('openingBalance', fn($sub) => $sub->where('name', 'like', "%{$keyword}%"));
            })
            ->orderBy('adjustment_date', 'desc')
            ->orderBy('id', 'desc');

        $data = $query->paginate($perPage);

        // Kembalikan dalam format JSON yang diharapkan Alpine.js
        return response()->json($data);
    }
}
