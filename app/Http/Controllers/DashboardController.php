<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

// Models
use App\Models\User;
use App\Models\OpeningBalance;
use App\Models\Income;
use App\Models\Expense;
use App\Models\Budget;
use App\Models\Receivable;
use App\Models\Payable;
use App\Services\Dashboard\CategoryHistoryService;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\DashboardSnapshot;
use App\Services\BudgetAutoGenerator;
use App\Support\FinancialVisibility;

class DashboardController extends Controller
{
    public function recentTransactions(Request $request)
    {
        $visibility = FinancialVisibility::fromRequest($request, 'dashboard', 'uid');
        $ownerId = $visibility->ownerId;
        $incomes = Income::withoutGlobalScopes()->whereNull('deleted_at')
            ->when($ownerId !== null, fn ($query) => $query->where('user_id', $ownerId))
            ->latest('transaction_date')->limit(10)
            ->get(['id', 'user_id', 'transaction_date', 'amount', 'description'])
            ->map(fn ($row) => [
                'id' => $row->id, 'user_id' => $row->user_id, 'date' => $row->transaction_date,
                'amount' => (float) $row->amount, 'description' => $row->description, 'type' => 'income',
            ]);
        $expenses = Expense::withoutGlobalScopes()->whereNull('deleted_at')
            ->when($ownerId !== null, fn ($query) => $query->where('user_id', $ownerId))
            ->latest('transaction_date')->limit(10)
            ->get(['id', 'user_id', 'transaction_date', 'amount', 'description'])
            ->map(fn ($row) => [
                'id' => $row->id, 'user_id' => $row->user_id, 'date' => $row->transaction_date,
                'amount' => (float) $row->amount, 'description' => $row->description, 'type' => 'expense',
            ]);

        return response()->json($incomes->concat($expenses)->sortByDesc('date')->take(10)->values());
    }

    public function index(Request $request, BudgetAutoGenerator $autoBudgets)
    {
        $autoBudgets->ensureCurrentMonth();
        // ==========================================================
        // [1] PARAMETER FILTER UTAMA
        // ==========================================================
        $period = DashboardPeriod::fromRequest($request);
        $mode = $period->mode;
        $visibility = FinancialVisibility::fromRequest($request, 'dashboard', 'uid');
        $canViewAll = $visibility->canViewAll;
        $uid = $visibility->ownerId === null ? 'all' : (string) $visibility->ownerId;
        $ySel = $period->year;
        $mSel = $period->month;

        // ==========================================================
        // [2] RANGE WAKTU & TEKS PERIODE
        // ==========================================================
        $startDate = $period->start;
        $endDate = $period->end;
        $displayPeriod = $period->label();
        $periodError = $period->error;
        $dateFrom = $startDate->toDateString();
        $dateTo = $endDate->toDateString();
        $singleMonth = $startDate->format('Y-m') === $endDate->format('Y-m');

        // ==========================================================
        // [3] BASE QUERY DENGAN FILTER USER
        // ==========================================================
        $obQ = OpeningBalance::withoutGlobalScopes()->when($uid !== 'all', function ($q) use ($uid) {
            $q->where(function ($qq) use ($uid) {
                if (Schema::hasColumn('opening_balances', 'user_id')) {
                    $qq->orWhere('user_id', $uid);
                }
                if (Schema::hasColumn('opening_balances', 'owner_id')) {
                    $qq->orWhere('owner_id', $uid);
                }
            });
        });
        $incQ = Income::withoutGlobalScopes()->when($uid !== 'all', fn($q) => $q->where('user_id', $uid))->when(Schema::hasColumn('incomes', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'));
        $expQ = Expense::withoutGlobalScopes()->when($uid !== 'all', fn($q) => $q->where('user_id', $uid))->when(Schema::hasColumn('expenses', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'));
        $rcvQ = Receivable::withoutGlobalScopes()->when($uid !== 'all', fn($q) => $q->where('user_id', $uid));
        $budQ = Budget::withoutGlobalScopes()->when(Schema::hasColumn('budgets', 'deleted_at'), fn ($q) => $q->whereNull('budgets.deleted_at'))
            ->when($uid !== 'all', function ($q) use ($uid) {
            if (Schema::hasColumn((new Budget)->getTable(), 'user_id')) {
                $q->where('user_id', $uid);
            } elseif (Schema::hasColumn((new Budget)->getTable(), 'owner_id')) {
                $q->where('owner_id', $uid);
            }
        });

        // ==========================================================
        // [4] - [7] KPI, NET WORTH, BURN RATE
        // ==========================================================
        $accountBalances = DashboardSnapshot::accounts($obQ, $endDate);
        $totalBalance = round(array_sum(array_column($accountBalances, 'balance')), 2);
        $totalIncome  = (clone $incQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $totalExpense = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $periodDays   = $startDate->diffInDays($endDate->copy()->startOfDay()) + 1;
        $today        = now();
        $elapsedDays  = ($today->between($startDate, $endDate)) ? ($startDate->diffInDays($today->copy()->startOfDay()) + 1) : $periodDays;
        $elapsedDays  = max(1, $elapsedDays);
        $burnRateDaily   = $totalExpense / $elapsedDays;
        $monthsInPeriod = 0;
        for ($monthDate = $startDate->copy()->startOfMonth(); $monthDate->lte($endDate); $monthDate->addMonth()) {
            $overlapStart = $monthDate->copy()->max($startDate);
            $overlapEnd = $monthDate->copy()->endOfMonth()->min($endDate);
            $monthsInPeriod += ($overlapStart->diffInDays($overlapEnd->copy()->startOfDay()) + 1) / $monthDate->daysInMonth;
        }
        $burnRateMonthly = $totalExpense / max(1, $monthsInPeriod);
        $daysCashOnHand = $burnRateDaily > 0 ? floor($totalBalance / $burnRateDaily) : 0;
        $monthsCashOnHand = $burnRateMonthly > 0 ? floor($totalBalance / $burnRateMonthly) : 0;
        $assetsCash = $totalBalance;
        
        $assetsReceivable = DashboardSnapshot::outstanding($rcvQ, 'cash_receipts', 'receivable_id', $endDate);
        $debtQ = Payable::withoutGlobalScopes()->when($uid !== 'all', fn ($q) => $q->where('user_id', $uid))
            ->whereNull('deleted_at');
        $totalDebt = DashboardSnapshot::outstanding($debtQ, 'payments', 'payable_id', $endDate);
        $netWorth = $assetsCash + $assetsReceivable - $totalDebt;

        // ==========================================================
        // [8] LINE CHART: BUDGET VS REALISASI BULANAN
        // ==========================================================
        $monthLineLabels  = [];
        $monthLineBudget  = [];
        $monthLineIncome  = [];
        $monthLineExpense = [];
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        $monthSql = $sqlite ? "CAST(strftime('%m', transaction_date) AS INTEGER)" : 'MONTH(transaction_date)';
        $yearSql = $sqlite ? "CAST(strftime('%Y', transaction_date) AS INTEGER)" : 'YEAR(transaction_date)';
        $incomeByDate = (clone $incQ)->selectRaw('DATE(transaction_date) d, SUM(amount) total')
            ->whereBetween('transaction_date', [$startDate, $endDate])->groupBy('d')->pluck('total', 'd');
        $expenseByDate = (clone $expQ)->selectRaw('DATE(transaction_date) d, SUM(amount) total')
            ->whereBetween('transaction_date', [$startDate, $endDate])->groupBy('d')->pluck('total', 'd');
        $budgetTable = (new Budget)->getTable();
        if (Schema::hasColumn($budgetTable, 'year') && Schema::hasColumn($budgetTable, 'month')) {
            $budgetEntries = (clone $budQ)->whereBetween('year', [$startDate->year, $endDate->year])->get(['year', 'month', 'amount']);
            $budgetByMonth = $budgetEntries->groupBy(fn ($row) => sprintf('%04d-%02d', $row->year, $row->month))
                ->map(fn ($rows) => (float) $rows->sum('amount'));
        } else {
            $budgetEntries = (clone $budQ)->whereBetween('period', [$startDate->copy()->startOfMonth(), $endDate])->get(['period', 'amount']);
            $budgetByMonth = $budgetEntries->groupBy(fn ($row) => Carbon::parse($row->period)->format('Y-m'))
                ->map(fn ($rows) => (float) $rows->sum('amount'));
        }
        $cashBuckets = [];
        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            $key = $singleMonth ? $date->toDateString() : $date->format('Y-m');
            $cashBuckets[$key]['budget'] = ($cashBuckets[$key]['budget'] ?? 0)
                + (float) ($budgetByMonth[$date->format('Y-m')] ?? 0) / $date->daysInMonth;
            $cashBuckets[$key]['income'] = ($cashBuckets[$key]['income'] ?? 0) + (float) ($incomeByDate[$date->toDateString()] ?? 0);
            $cashBuckets[$key]['expense'] = ($cashBuckets[$key]['expense'] ?? 0) + (float) ($expenseByDate[$date->toDateString()] ?? 0);
        }
        foreach ($cashBuckets as $key => $bucket) {
            $monthLineLabels[] = $singleMonth ? Carbon::parse($key)->format('d M') : Carbon::parse($key.'-01')->format('M Y');
            $monthLineBudget[] = round($bucket['budget'], 2);
            $monthLineIncome[] = round($bucket['income'], 2);
            $monthLineExpense[] = round($bucket['expense'], 2);
        }

        // ==========================================================
        // [9] & [10] PIE CHARTS
        // ==========================================================
        $pieRows = collect($accountBalances)->filter(fn ($row) => $row['balance'] > 0)->sortByDesc('balance')->values();
        $pieLabels = $pieRows->pluck('name')->values();
        $pieValues = $pieRows->pluck('balance')->values();
        $pieExpenseRows = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])->when(Schema::hasTable('expense_types'), function ($q) {
            $q->leftJoin('expense_types', 'expense_types.id', '=', 'expenses.expense_type_id')->selectRaw("COALESCE(expense_types.name, 'Tanpa Jenis') AS name, SUM(expenses.amount) AS total")->groupBy('name')->havingRaw('SUM(expenses.amount) > 0');
        }, function ($q) {
            $q->selectRaw("COALESCE(expense_type_id, 'Tanpa Jenis') AS name, SUM(amount) AS total")->groupBy('name')->havingRaw('SUM(amount) > 0');
        })->orderByDesc('total')->get();
        $pieIncomeRows = (clone $incQ)->whereBetween('transaction_date', [$startDate, $endDate])->when(Schema::hasTable('income_types'), function ($q) {
            $q->leftJoin('income_types', 'income_types.id', '=', 'incomes.income_type_id')->selectRaw("COALESCE(income_types.name, 'Tanpa Jenis') AS name, SUM(incomes.amount) AS total")->groupBy('name')->havingRaw('SUM(incomes.amount) > 0');
        }, function ($q) {
            $q->selectRaw("COALESCE(income_type_id, 'Tanpa Jenis') AS name, SUM(amount) AS total")->groupBy('name')->havingRaw('SUM(amount) > 0');
        })->orderByDesc('total')->get();

        // ==========================================================
        // [11] & [12] DATA UNTUK HEATMAPS
        // ==========================================================
        $heatmap = [];
        $heatmapMeta = [];
        $yearlyHeatmapData = [];
        $maxYearlyExpense = 0;

        if ($singleMonth) {
            // Untuk rentang satu bulan, tampilkan hanya tanggal yang dipilih.
            $heatmapMeta = ['year' => $startDate->year, 'month' => $startDate->month, 'firstWeekday' => (int) $startDate->dayOfWeek];
            $expPerDay = (clone $expQ)->selectRaw('DATE(transaction_date) d, SUM(amount) total')->whereBetween('transaction_date', [$startDate, $endDate])->groupBy('d')->pluck('total', 'd');
            foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
                $heatmap[] = ['day' => $date->day, 'value' => (int) ($expPerDay[$date->toDateString()] ?? 0)];
            }
        } else {
            // Untuk rentang lebih panjang, kelompokkan per bulan dalam tahun terpilih.
            $yearlyExpenseAgg = (clone $expQ)
                ->selectRaw("$yearSql as year, $monthSql as month, SUM(amount) as total")
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('year', 'month')
                ->get();

            $maxYearlyExpense = $yearlyExpenseAgg->max('total') ?? 1;

            foreach ($yearlyExpenseAgg as $item) {
                $yearlyHeatmapData[$item->year][$item->month] = $item->total;
            }
        }

        // ==========================================================
        // [13] DATA UNTUK GRAFIK PERBANDINGAN ANGGARAN
        // ==========================================================
        $budgetComparisonData = [];
        if (Schema::hasTable('budgets') && Schema::hasTable('expense_types')
            && Schema::hasColumn('budgets', 'year') && Schema::hasColumn('budgets', 'month')) {
            $budgetRows = (clone $budQ)->whereBetween('budgets.year', [$startDate->year, $endDate->year])
                ->join('expense_types', 'budgets.expense_type_id', '=', 'expense_types.id')
                ->get(['expense_types.name', 'budgets.year', 'budgets.month', 'budgets.amount']);
            $budgets = [];
            foreach ($budgetRows as $row) {
                $monthStart = Carbon::create((int) $row->year, (int) $row->month, 1)->startOfDay();
                $overlapStart = $monthStart->copy()->max($startDate);
                $overlapEnd = $monthStart->copy()->endOfMonth()->min($endDate);
                if ($overlapStart->gt($overlapEnd)) continue;
                $fraction = ($overlapStart->diffInDays($overlapEnd->copy()->startOfDay()) + 1) / $monthStart->daysInMonth;
                $budgets[$row->name] = ($budgets[$row->name] ?? 0) + (float) $row->amount * $fraction;
            }

            // Realisasi menggunakan tanggal transaksi dalam rentang global.
            $expenses = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])
                ->join('expense_types', 'expenses.expense_type_id', '=', 'expense_types.id')
                ->selectRaw('expense_types.name, SUM(expenses.amount) as total')
                ->groupBy('expense_types.name')
                ->pluck('total', 'name');

            // 3. Gabungkan data
            $allCategoryNames = collect(array_keys($budgets))->merge($expenses->keys())->unique();

            foreach ($allCategoryNames as $name) {
                $budgetAmount = round((float)($budgets[$name] ?? 0), 2);
                $expenseAmount = (float)($expenses[$name] ?? 0);

                if ($budgetAmount == 0 && $expenseAmount == 0) continue;

                $budgetComparisonData[] = [
                    'name'       => $name,
                    'budget'     => $budgetAmount,
                    'expense'    => $expenseAmount,
                    'percentage' => $budgetAmount > 0 ? round(($expenseAmount / $budgetAmount) * 100, 1) : null,
                ];
            }
            // Urutkan berdasarkan Anggaran terbesar
            usort($budgetComparisonData, fn($a, $b) => $b['budget'] <=> $a['budget']);
        }

        // ==========================================================
        // [14] DATA DROPDOWN USER
        // ==========================================================
        $users = User::select('id', 'name')
            ->when(! $canViewAll, fn ($query) => $query->whereKey($request->user()->id))
            ->orderBy('name')->get();
        $categoryHistory = CategoryHistoryService::build($request, clone $expQ, clone $incQ, $period);

        // ==========================================================
        // [15] KIRIM KE VIEW
        // ==========================================================
        return view('dashboard', array_merge(compact(
            'mode',
            'uid',
            'canViewAll',
            'ySel',
            'mSel',
            'displayPeriod',
            'periodError',
            'dateFrom',
            'dateTo',
            'singleMonth',
            'totalIncome',
            'totalExpense',
            'totalBalance',
            'netWorth',
            'burnRateDaily',
            'burnRateMonthly',
            'assetsReceivable',
            'totalDebt',
            'daysCashOnHand',
            'monthsCashOnHand',
            'monthLineLabels',
            'monthLineBudget',
            'monthLineIncome',
            'monthLineExpense',
            'heatmap',
            'heatmapMeta',
            'pieLabels',
            'pieValues',
            'pieExpenseRows',
            'pieIncomeRows',
            'users',
            'yearlyHeatmapData',
            'maxYearlyExpense',
            'budgetComparisonData'
        ), $categoryHistory));
    }
}
