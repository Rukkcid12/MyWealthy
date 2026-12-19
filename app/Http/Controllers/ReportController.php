<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Income;
use App\Models\ExpenseType;
use App\Models\IncomeType;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    /** Ambil range tanggal dari query; default = bulan ini. */
    private function parseDateRange(Request $request): array
    {
        $startInput = $request->query('start_date');
        $endInput   = $request->query('end_date');

        $start = $startInput ? Carbon::parse($startInput)->startOfDay() : now()->startOfMonth()->startOfDay();
        $end   = $endInput   ? Carbon::parse($endInput)->endOfDay()     : now()->endOfMonth()->endOfDay();

        return [$start, $end];
    }

    /** Page size aman. */
    private function pageSize(Request $request): int
    {
        $n = (int) $request->query('page_size', 10);
        return in_array($n, [10, 25, 50, 100], true) ? $n : 10;
    }

    /** Data dropdown filter (tanpa owner). */
    private function commonFilters(): array
    {
        return [
            'expenseTypes' => ExpenseType::select('id', 'name')->orderBy('name')->get(),
            'incomeTypes'  => IncomeType::select('id', 'name')->orderBy('name')->get(),
        ];
    }

    // =========================
    // REPORT PENGELUARAN (SEMUA USER)
    // Filter: tanggal + kategori
    // =========================
    public function expenses(Request $request)
    {
        [$start, $end] = $this->parseDateRange($request);

        $typeId  = $request->query('expense_type', 'all');
        $perPage = $this->pageSize($request);

        // Base query untuk total (SEMUA USER) => matikan global scope owner/user
        $baseQ = Expense::query()
            ->withoutGlobalScopes()
            ->whereBetween('transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('expense_type_id', $typeId));

        $sumAllExpenses = (float) (clone $baseQ)->sum('amount');

        // TOP 10 per jenis (SEMUA USER)
        $top10 = Expense::query()
            ->withoutGlobalScopes()
            ->leftJoin('expense_types as et', 'et.id', '=', 'expenses.expense_type_id')
            ->whereBetween('expenses.transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('expenses.expense_type_id', $typeId))
            ->selectRaw('
                COALESCE(et.name, "Tanpa Jenis") as label,
                COUNT(expenses.id) as trx_count,
                SUM(expenses.amount) as total,
                AVG(expenses.amount) as avg_amount
            ')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // RIWAYAT (SEMUA USER)
        $histQ = Expense::query()
            ->withoutGlobalScopes()
            ->leftJoin('expense_types as et', 'et.id', '=', 'expenses.expense_type_id')
            ->leftJoin('opening_balances as ob', 'ob.id', '=', 'expenses.opening_balance_id')
            ->whereBetween('expenses.transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('expenses.expense_type_id', $typeId));

        $history = $histQ->selectRaw('
                expenses.id,
                expenses.transaction_date as txn_date,
                expenses.amount,
                expenses.description as title,
                COALESCE(et.name, "Tanpa Jenis") as type_name,
                COALESCE(ob.name, CONCAT("Akun #", expenses.opening_balance_id)) as account_name
            ')
            ->orderByDesc('expenses.transaction_date')
            ->orderByDesc('expenses.id')
            ->paginate($perPage);

        $sumHistory = (float) (clone $baseQ)->sum('amount');

        return view('reports.expenses', array_merge($this->commonFilters(), [
            'typeId'         => $typeId,
            'start'          => $start->toDateString(),
            'end'            => $end->toDateString(),
            'perPage'        => $perPage,
            'top10'          => $top10,
            'sumAllExpenses' => $sumAllExpenses,
            'history'        => $history,
            'sumHistory'     => $sumHistory,
        ]));
    }

    // =========================
    // REPORT PENERIMAAN (SEMUA USER)
    // Filter: tanggal + kategori
    // =========================
    public function incomes(Request $request)
    {
        [$start, $end] = $this->parseDateRange($request);

        $typeId  = $request->query('income_type', 'all');
        $perPage = $this->pageSize($request);

        // Base query untuk total (SEMUA USER)
        $baseQ = Income::query()
            ->withoutGlobalScopes()
            ->whereBetween('transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('income_type_id', $typeId));

        $sumAllIncomes = (float) (clone $baseQ)->sum('amount');

        // TOP 10 per jenis (SEMUA USER)
        $top10 = Income::query()
            ->withoutGlobalScopes()
            ->leftJoin('income_types as it', 'it.id', '=', 'incomes.income_type_id')
            ->whereBetween('incomes.transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('incomes.income_type_id', $typeId))
            ->selectRaw('COALESCE(it.name, "Tanpa Jenis") as label, SUM(incomes.amount) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // RIWAYAT (SEMUA USER)
        $histQ = Income::query()
            ->withoutGlobalScopes()
            ->leftJoin('income_types as it', 'it.id', '=', 'incomes.income_type_id')
            ->leftJoin('opening_balances as ob', 'ob.id', '=', 'incomes.opening_balance_id')
            ->whereBetween('incomes.transaction_date', [$start, $end])
            ->when($typeId !== 'all', fn($q) => $q->where('incomes.income_type_id', $typeId));

        $history = $histQ->selectRaw('
                incomes.id,
                incomes.transaction_date as txn_date,
                incomes.amount,
                incomes.description as title,
                COALESCE(it.name, "Tanpa Jenis") as type_name,
                COALESCE(ob.name, CONCAT("Akun #", incomes.opening_balance_id)) as account_name
            ')
            ->orderByDesc('incomes.transaction_date')
            ->orderByDesc('incomes.id')
            ->paginate($perPage, ['*'], 'page');

        $sumHistory = (float) (clone $baseQ)->sum('amount');

        return view('reports.incomes', array_merge($this->commonFilters(), [
            'typeId'         => $typeId,
            'start'          => $start->toDateString(),
            'end'            => $end->toDateString(),
            'perPage'        => $perPage,
            'top10'          => $top10,
            'sumAllIncomes'  => $sumAllIncomes,
            'history'        => $history,
            'sumHistory'     => $sumHistory,
        ]));
    }
}
