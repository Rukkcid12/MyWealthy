<?php

namespace App\Http\Controllers;

use App\Models\Payable;
use App\Models\Creditur;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\CurrentAmount;

class PayableController extends Controller
{
    /**
     * Bersihkan jumlah dari format IDR.
     */
    private function normalizeAmount(string $formattedAmount): float
    {
        $cleaned = str_replace('.', '', $formattedAmount);
        $cleaned = str_replace(',', '.', $cleaned);
        return (float) $cleaned;
    }

    public function index(Request $request)
    {
        $userId = Auth::id();
        $q      = $request->query('q');

        // Dropdown akun (sumber dana)
        $raw = OpeningBalance::query()
            ->where('user_id', $userId)
            ->get(['id', 'name', 'bank_id', 'current_amount', 'bank_id']);

        $accounts = $raw->map(function ($a) {
            $label = ($a->bank_id ? $a->bank_id . ' – ' : '')
                . $a->name
                . ' (Saldo: ' . number_format((float)$a->current_amount, 2, ',', '.') . ')';
            return (object) [
                'id'             => $a->id,
                'bank_id'        => $a->bank_id,
                'name'           => $a->name,
                'display_label'  => $label,
                'current_amount' => (float) $a->current_amount,
            ];
        });

        // Dropdown Creditur
        $parties = Creditur::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        // List Hutang milik user
        $payables = Payable::query()
            ->with(['party:id,name', 'openingBalance:id,name'])
            ->where('user_id', $userId)
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->whereHas('party', fn($p) => $p->where('name', 'like', "%{$q}%"));
                });
            })
            // PERBAIKAN: menggunakan transaction_date, bukan tanggal_pinjam
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(10);

        // $cashAccounts HANYA berisi data $accounts (untuk dropdown pembayaran)
        $cashAccounts = $accounts;

        // KIRIM data agar dropdown Creditur (parties) muncul
        return view('hp.payables.index', compact('payables', 'parties', 'accounts', 'cashAccounts', 'q'));
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'creditor_party_id'  => ['required', Rule::exists('crediturs', 'id')],
            'transaction_date'   => ['required', 'date'],
            'formatted_amount'   => ['required', 'string'],
            'due_date'           => ['required', 'date'],
            'comment'            => ['nullable', 'string'],
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')
                    ->where(fn($q) => $q->where('user_id', $userId)),
            ],
            'toggleDisburse'     => ['nullable', 'string'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        // Jika toggleDisburse tidak aktif, jangan lanjutkan (asumsi field di DB nullable)
        if (empty($validated['toggleDisburse']) || empty($validated['opening_balance_id'])) {
            return back()->withInput()->withErrors('Pencairan dana harus dicatat sebagai pengeluaran kas.');
        }

        $openingBalance = OpeningBalance::where('user_id', $userId)
            ->findOrFail($validated['opening_balance_id'], ['bank_id']);

        DB::transaction(function () use ($validated, $userId, $amount, $openingBalance) {
            Payable::create([
                'user_id'            => $userId,
                'opening_balance_id' => $validated['opening_balance_id'],
                'bank_id'            => $openingBalance->bank_id,
                'creditor_party_id'  => $validated['creditor_party_id'],
                'transaction_date'   => $validated['transaction_date'],
                'loan_amount'        => $amount,
                'due_date'           => $validated['due_date'] ?? null,
                'status'             => 'Aktif',
                'comment'            => $validated['comment'] ?? null,
                'payment_amount'     => 0,
            ]);
        });

        CurrentAmount::sync((int)$validated['opening_balance_id']);

        return back()->with('status', 'Hutang berhasil dicatat.');
    }

    public function update(Request $request, Payable $payable)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'creditor_party_id'  => ['required', Rule::exists('crediturs', 'id')],
            'transaction_date'   => ['required', 'date'],
            'formatted_amount'   => ['required', 'string'],
            'due_date'           => ['nullable', 'date'],
            'comment'            => ['nullable', 'string'],
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')
                    ->where(fn($q) => $q->where('user_id', $userId)),
            ],
        ]);

        // "5.000.000" -> 5000000
        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()
                ->withInput()
                ->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        // Ambil bank_id dari opening balance yang dipilih
        $openingBalance = OpeningBalance::where('user_id', $userId)
            ->findOrFail($validated['opening_balance_id'], ['bank_id']);

        DB::transaction(function () use ($payable, $validated, $amount, $openingBalance, $userId) {
            $payable->update([
                'user_id'            => $userId,  // tidak masalah di-set ulang
                'opening_balance_id' => $validated['opening_balance_id'],
                'bank_id'            => $openingBalance->bank_id,
                'creditor_party_id'    => $validated['creditor_party_id'],
                'transaction_date'   => $validated['transaction_date'],
                'loan_amount'        => $amount,
                'due_date'           => $validated['due_date'] ?? null,
                'comment'            => $validated['comment'] ?? null,
                // status & payment_amount tetap dibiarkan seperti sebelumnya
            ]);
        });

        // Recalc saldo sudah di-handle oleh event di model Payable (booted)
        return back()->with('status', 'Hutang berhasil diperbarui.');
    }

    public function destroy(Payable $payable)
    {
        $userId = Auth::id();

        DB::transaction(function () use ($payable) {
            $payable->delete();
        });

        return back()->with('status', 'Hutang berhasil dihapus.');
    }
}
