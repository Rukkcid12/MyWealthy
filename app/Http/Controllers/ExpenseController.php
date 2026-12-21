<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\CurrentAmount;
use App\Support\DataGrid;

class ExpenseController extends Controller
{
    /**
     * Form + riwayat pengeluaran.
     * $accounts -> tiap item punya: id, name, display_label, current_amount
     * agar cocok dengan blade (teks option dan data-current-amount).
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // Dropdown akun: hanya akun milik user login
        $raw = OpeningBalance::query()
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get(['id', 'name', 'current_amount']);

        $accounts = $raw->map(function ($a) {
            $label = ($a->legal_number ? $a->legal_number . ' – ' : '')
                . $a->name
                . ' (Saldo: ' . number_format((float)$a->current_amount, 2, ',', '.') . ')';
            return (object) [
                'id'             => $a->id,
                'name'           => $a->name,                    
                'display_label'  => $label,                      
                'current_amount' => (float) $a->current_amount,
            ];
        });

        $expenseTypes = ExpenseType::orderBy('name')->get(['id', 'name']);

        $baseQuery = Expense::query()->where('user_id', $userId);
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthTotal = (clone $baseQuery)->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');
        $monthCount = (clone $baseQuery)->whereBetween('transaction_date', [$monthStart, $monthEnd])->count();
        $totalCount = (clone $baseQuery)->count();

        $expenses = DataGrid::paginate(
            $baseQuery->with(['openingBalance:id,name', 'expenseType:id,name']),
            $request,
            ['description', 'openingBalance.name', 'expenseType.name'],
            [
                'account' => fn ($query, $value) => ctype_digit($value) ? $query->where('opening_balance_id', $value) : null,
                'type' => fn ($query, $value) => ctype_digit($value) ? $query->where('expense_type_id', $value) : null,
                'date_from' => fn ($query, $value) => $this->validDate($value) ? $query->whereDate('transaction_date', '>=', $value) : null,
                'date_to' => fn ($query, $value) => $this->validDate($value) ? $query->whereDate('transaction_date', '<=', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('transaction_date')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('transaction_date')->orderBy('id'),
                'amount_high' => fn ($query) => $query->orderByDesc('amount')->orderByDesc('id'),
                'amount_low' => fn ($query) => $query->orderBy('amount')->orderByDesc('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'transaction_date', 'type' => 'date'],
                'account' => ['field' => 'openingBalance.name', 'type' => 'text'],
                'type' => ['field' => 'expenseType.name', 'type' => 'text'],
                'amount' => ['field' => 'amount', 'type' => 'number'],
                'description' => ['field' => 'description', 'type' => 'text'],
            ],
        );

        return view('pengeluaran.transaksi.index', compact('accounts', 'expenseTypes', 'expenses', 'monthTotal', 'monthCount', 'totalCount'));
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function normalizeAmount(string $formattedAmount): float
    {
        // 1. Hapus semua titik (pemisah ribuan)
        $cleaned = str_replace('.', '', $formattedAmount);

        // 2. Ganti koma (desimal IDR) menjadi titik (desimal PHP/DB)
        $cleaned = str_replace(',', '.', $cleaned);

        // 3. Konversi ke float
        return (float) $cleaned;
    }

    /**
     * Simpan pengeluaran.
     */
    public function store(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')
                    ->where(fn($q) => $q->where('user_id', $userId)),
            ],
            'expense_type_id'   => ['required', Rule::exists('expense_types', 'id')],
            'transaction_date'  => ['required', 'date'],
            'formatted_amount'  => ['required', 'string'],
            'description'       => ['nullable', 'string'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        $openingBalanceId = $validated['opening_balance_id'];

        $openingBalance = OpeningBalance::where('user_id', $userId)
            ->findOrFail($openingBalanceId, ['bank_id', 'id']);

        DB::transaction(function () use ($validated, $userId, $amount, $openingBalance) {
            Expense::create([
                'user_id'            => $userId,
                'opening_balance_id' => $validated['opening_balance_id'],
                'bank_id'            => $openingBalance->bank_id,
                'expense_type_id'    => $validated['expense_type_id'],
                'transaction_date'   => $validated['transaction_date'],
                'amount'             => $amount,
                'description'        => $validated['description'] ?? null,
            ]);
        });

        // Ground truth: hitung ulang saldo akun
        CurrentAmount::sync((int)$validated['opening_balance_id']);

        return to_route('pengeluaran.transaksi.index', ['tab' => 'history'])->with('status', 'Transaksi pengeluaran berhasil disimpan.');
    }

    /**
     * Perbarui pengeluaran
     */
    public function update(Request $request, $id)
    {
        $userId = Auth::id();
        $expense = Expense::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')
                    ->where(fn($q) => $q->where('user_id', $userId)),
            ],
            'expense_type_id'   => ['required', Rule::exists('expense_types', 'id')],
            'transaction_date'  => ['required', 'date'],
            'formatted_amount'  => ['required', 'string'],
            'description'       => ['nullable', 'string'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        $oldId = (int)$expense->opening_balance_id;
        $newId = (int)$validated['opening_balance_id'];
        $newAccount = OpeningBalance::where('user_id', $userId)->findOrFail($newId, ['bank_id']);

        $updateData = array_merge($validated, ['amount' => $amount, 'formatted_amount' => null,]);

        unset($updateData['formatted_amount']);
        $updateData['bank_id'] = $newAccount->bank_id;

        DB::transaction(fn() => $expense->update($updateData));

        // Sinkron akun lama & baru (kalau pindah akun)
        CurrentAmount::syncMany([$oldId, $newId]);

        return back()->with('status', 'Transaksi pengeluaran berhasil diperbarui.');
    }

    /**
     * Hapus pengeluaran.
     */
    public function destroy($id)
    {
        $userId = Auth::id();
        $expense = Expense::where('user_id', $userId)->findOrFail($id);
        $accountId = (int)$expense->opening_balance_id;

        DB::transaction(fn() => $expense->delete());

        CurrentAmount::sync($accountId);

        return back()->with('status', 'Transaksi pengeluaran berhasil dihapus.');
    }
}
