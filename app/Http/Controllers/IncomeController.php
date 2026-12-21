<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\IncomeType;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\CurrentAmount;
use App\Support\DataGrid;

class IncomeController extends Controller
{
    /**
     * Form + riwayat pemasukan.
     * $accounts: setiap item PUNYA ->id, ->name, ->display_label, ->current_amount
     * supaya kompatibel dengan semua varian blade.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // Ambil akun milik user login
        $raw = OpeningBalance::query()
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get(['id', 'name', 'current_amount']);

        // Bentuk payload yang konsisten dgn blade
        $accounts = $raw->map(function ($a) {
            $label = ($a->legal_number ? $a->legal_number . ' – ' : '')
                . $a->name
                . ' (Saldo: ' . number_format((float)$a->current_amount, 2, ',', '.') . ')';

            return (object) [
                'id'              => $a->id,
                'name'            => $a->name,
                'display_label'   => $label,
                'current_amount'  => (float) $a->current_amount,
            ];
        });

        $incomeTypes = IncomeType::orderBy('name')->get(['id', 'name']);

        $baseQuery = Income::query()->where('user_id', $userId);
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthTotal = (clone $baseQuery)->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');
        $monthCount = (clone $baseQuery)->whereBetween('transaction_date', [$monthStart, $monthEnd])->count();
        $totalCount = (clone $baseQuery)->count();

        $incomes = DataGrid::paginate(
            $baseQuery->with(['openingBalance:id,name', 'incomeType:id,name']),
            $request,
            ['description', 'openingBalance.name', 'incomeType.name'],
            [
                'account' => fn ($query, $value) => ctype_digit($value) ? $query->where('opening_balance_id', $value) : null,
                'type' => fn ($query, $value) => ctype_digit($value) ? $query->where('income_type_id', $value) : null,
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
                'type' => ['field' => 'incomeType.name', 'type' => 'text'],
                'amount' => ['field' => 'amount', 'type' => 'number'],
                'description' => ['field' => 'description', 'type' => 'text'],
            ],
        );

        return view('pemasukan.transaksi.index', compact('accounts', 'incomeTypes', 'incomes', 'monthTotal', 'monthCount', 'totalCount'));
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
     * Simpan pemasukan ke akun milik user login.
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
            'income_type_id'         => ['required', Rule::exists('income_types', 'id')],
            'transaction_date'       => ['required', 'date'],
            'formatted_amount'       => ['required', 'string'],
            'description'            => ['nullable', 'string'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        // 1. Ambil ID akun yang dipilih
        $openingBalanceId = $validated['opening_balance_id'];

        // 2. Cari model OpeningBalance untuk mendapatkan bank_id-nya
        $openingBalance = OpeningBalance::where('user_id', $userId)
            ->findOrFail($openingBalanceId, ['bank_id', 'id']);

        DB::transaction(function () use ($validated, $userId, $amount, $openingBalance) {
            Income::create([
                'user_id'            => $userId,
                'opening_balance_id' => $validated['opening_balance_id'],
                'bank_id'            => $openingBalance->bank_id,
                'income_type_id'     => $validated['income_type_id'],
                'transaction_date'   => $validated['transaction_date'],
                'amount'             => $amount,
                'description'        => $validated['description'] ?? null,
            ]);
        });

        CurrentAmount::sync((int)$validated['opening_balance_id']); // ground truth

        return to_route('pemasukan.transaksi.index', ['tab' => 'history'])->with('status', 'Transaksi pemasukan berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $userId = Auth::id();
        $income = Income::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')
                    ->where(fn($q) => $q->where('user_id', $userId)),
            ],
            'income_type_id'   => ['required', Rule::exists('income_types', 'id')],
            'transaction_date' => ['required', 'date'],
            'formatted_amount' => ['required', 'string'],
            'description'      => ['nullable', 'string'],
        ]);

        $amount = $this->normalizeAmount($validated['formatted_amount']);

        if (!is_finite($amount) || $amount <= 0) {
            return back()->withInput()->withErrors(['formatted_amount' => 'Jumlah harus lebih dari 0.']);
        }

        $oldId = (int)$income->opening_balance_id;
        $newId = (int)$validated['opening_balance_id'];
        $newAccount = OpeningBalance::where('user_id', $userId)->findOrFail($newId, ['bank_id']);

        $updateData = array_merge($validated, ['amount' => $amount, 'formatted_amount' => null,]);

        unset($updateData['formatted_amount']);
        $updateData['bank_id'] = $newAccount->bank_id;

        DB::transaction(fn() => $income->update($updateData));

        CurrentAmount::syncMany([$oldId, $newId]);

        return back()->with('status', 'Transaksi pemasukan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $userId = Auth::id();
        $income = Income::where('user_id', $userId)->findOrFail($id);
        $accountId = (int)$income->opening_balance_id;

        DB::transaction(fn() => $income->delete());

        CurrentAmount::sync($accountId);

        return back()->with('status', 'Transaksi pemasukan berhasil dihapus.');
    }
}
