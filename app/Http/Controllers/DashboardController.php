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

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ==========================================================
        // [1] PARAMETER FILTER UTAMA
        // ==========================================================
        $mode = $request->string('mode', 'month')->toString();
        $uid  = $request->input('uid', 'all');
        $ySel = (int) $request->input('y', now()->year);
        $mSel = (int) $request->input('m', now()->month);

        // ==========================================================
        // [2] RANGE WAKTU & TEKS PERIODE
        // ==========================================================
        if ($mode === 'year') {
            $startDate = Carbon::create($ySel, 1, 1)->startOfYear();
            $endDate   = (clone $startDate)->endOfYear();
            $displayPeriod = "Tahun {$ySel}";
        } else {
            $startDate = Carbon::create($ySel, $mSel, 1)->startOfMonth();
            $endDate   = (clone $startDate)->endOfMonth();
            $displayPeriod = $startDate->isoFormat('MMMM Y');
            $mode = 'month';
        }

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
        $budQ = Budget::withoutGlobalScopes()->when($uid !== 'all', function ($q) use ($uid) {
            if (Schema::hasColumn((new Budget)->getTable(), 'user_id')) {
                $q->where('user_id', $uid);
            } elseif (Schema::hasColumn((new Budget)->getTable(), 'owner_id')) {
                $q->where('owner_id', $uid);
            }
        });

        // ==========================================================
        // [4] - [7] KPI, NET WORTH, BURN RATE
        // ==========================================================
        $totalBalance = (clone $obQ)->sum('current_amount');
        $totalIncome  = (clone $incQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $totalExpense = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $periodDays   = $startDate->diffInDays($endDate) + 1;
        $today        = now();
        $elapsedDays  = ($today->between($startDate, $endDate)) ? ($startDate->diffInDays($today) + 1) : $periodDays;
        $elapsedDays  = max(1, $elapsedDays);
        $burnRateDaily   = $totalExpense / $elapsedDays;
        if ($mode === 'month') {
            $monthsInPeriod = 1;
        } else {
            $monthsInPeriod = 12;
        }
        $burnRateMonthly = $totalExpense / max(1, $monthsInPeriod);
        $daysCashOnHand = $burnRateDaily > 0 ? floor($totalBalance / $burnRateDaily) : 0;
        $monthsCashOnHand = $burnRateMonthly > 0 ? floor($totalBalance / $burnRateMonthly) : 0;
        $assetsCash = $totalBalance;
        
        $assetsReceivableQ = (clone $rcvQ);
        $rcvTable = (new Receivable)->getTable();
        
        // Exclude status yang sudah lunas / selesai
        if (Schema::hasColumn($rcvTable, 'status')) {
            $inactiveStatuses = ['paid', 'lunas', 'closed', 'selesai'];
            $assetsReceivableQ->whereNotIn('status', $inactiveStatuses);
        }
        
        // Hitung sisa outstanding = pokok - sudah dibayar
        $assetsReceivable = (float) $assetsReceivableQ
            ->selectRaw('SUM(CASE WHEN loan_amount > COALESCE(payment_amount, 0) THEN loan_amount - COALESCE(payment_amount, 0) ELSE 0 END) as total_outstanding')
            ->value('total_outstanding');
        
        $assetsReceivable = $assetsReceivable ?? 0;
        $candidateDebtTables = ['payables', 'debts', 'hutang', 'loans', 'borrowings'];
        $debtTable = null;
        foreach ($candidateDebtTables as $t) {
            if (Schema::hasTable($t)) {
                $debtTable = $t;
                break;
            }
        }
        $totalDebt = 0.0;
        if ($debtTable) {
            $amountCol = null;
            foreach (['loan_amount', 'amount', 'nominal', 'total', 'nilai'] as $c) {
                if (Schema::hasColumn($debtTable, $c)) {
                    $amountCol = $c;
                    break;
                }
            }
            if ($amountCol) {
                $debtQ = DB::table($debtTable);
                if ($uid !== 'all') {
                    if (Schema::hasColumn($debtTable, 'user_id')) {
                        $debtQ->where('user_id', $uid);
                    } elseif (Schema::hasColumn($debtTable, 'owner_id')) {
                        $debtQ->where('owner_id', $uid);
                    }
                }
                if (Schema::hasColumn($debtTable, 'status')) {
                    $activeStatuses = ['aktif', 'active', 'open', 'running', 'unpaid', 'outstanding'];
                    $debtQ->whereIn('status', $activeStatuses);
                }
                $totalDebt = (float) $debtQ->sum($amountCol);
            }
        }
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
        $periodSql = $sqlite ? "CAST(strftime('%m', period) AS INTEGER)" : 'MONTH(period)';
        $incYear = (clone $incQ)->selectRaw("$monthSql m, SUM(amount) total")->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total', 'm');
        $expYear = (clone $expQ)->selectRaw("$monthSql m, SUM(amount) total")->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total', 'm');
        $budgetTable = (new Budget)->getTable();
        if (Schema::hasColumn($budgetTable, 'year') && Schema::hasColumn($budgetTable, 'month')) {
            $budYear = (clone $budQ)->selectRaw('month m, SUM(amount) total')->where('year', $ySel)->groupBy('m')->pluck('total', 'm');
        } else {
            $budYear = (clone $budQ)->selectRaw("$periodSql m, SUM(amount) total")->whereYear('period', $ySel)->groupBy('m')->pluck('total', 'm');
        }
        for ($m = 1; $m <= 12; $m++) {
            $monthLineLabels[]  = Carbon::create($ySel, $m, 1)->isoFormat('MMM');
            $monthLineBudget[]  = (int) ($budYear[$m] ?? 0);
            $monthLineIncome[]  = (int) ($incYear[$m] ?? 0);
            $monthLineExpense[] = (int) ($expYear[$m] ?? 0);
        }

        // ==========================================================
        // [9] & [10] PIE CHARTS
        // ==========================================================
        $pieRows = (clone $obQ)->select('name', 'current_amount')->where('current_amount', '>', 0)->orderByDesc('current_amount')->get();
        $pieLabels = $pieRows->pluck('name')->values();
        $pieValues = $pieRows->pluck('current_amount')->map(fn($v) => (float) $v)->values();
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

        if ($mode === 'month') {
            // Data untuk heatmap bulanan (harian)
            $heatmapMeta = ['year' => $ySel, 'month' => $mSel, 'firstWeekday' => (int) Carbon::create($ySel, $mSel, 1)->dayOfWeek, 'days' => $startDate->daysInMonth];
            $expPerDay = (clone $expQ)->selectRaw('DATE(transaction_date) d, SUM(amount) total')->whereBetween('transaction_date', [$startDate, $endDate])->groupBy('d')->pluck('total', 'd');
            for ($day = 1; $day <= $startDate->daysInMonth; $day++) {
                $dateStr = Carbon::create($ySel, $mSel, $day)->toDateString();
                $heatmap[] = ['day' => $day, 'value' => (int) ($expPerDay[$dateStr] ?? 0)];
            }
        } else { // mode === 'year'
            // Data untuk heatmap tahunan (bulanan)
            $startYear = $ySel - 4; // Ambil data 5 tahun terakhir
            $yearlyExpenseAgg = (clone $expQ)
                ->selectRaw("$yearSql as year, $monthSql as month, SUM(amount) as total")
                ->whereYear('transaction_date', '>=', $startYear)
                ->whereYear('transaction_date', '<=', $ySel)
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
        if ($mode === 'month' && Schema::hasTable('budgets') && Schema::hasTable('expense_types')) {
            // 1. Ambil Anggaran per jenis untuk bulan terpilih
            $budgets = (clone $budQ)->where('year', $ySel)->where('month', $mSel)
                ->join('expense_types', 'budgets.expense_type_id', '=', 'expense_types.id')
                ->pluck('budgets.amount', 'expense_types.name');

            // 2. Ambil Realisasi Pengeluaran per jenis untuk bulan terpilih
            $expenses = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])
                ->join('expense_types', 'expenses.expense_type_id', '=', 'expense_types.id')
                ->selectRaw('expense_types.name, SUM(expenses.amount) as total')
                ->groupBy('expense_types.name')
                ->pluck('total', 'name');

            // 3. Gabungkan data
            $allCategoryNames = $budgets->keys()->merge($expenses->keys())->unique();

            foreach ($allCategoryNames as $name) {
                $budgetAmount = (float)($budgets[$name] ?? 0);
                $expenseAmount = (float)($expenses[$name] ?? 0);

                if ($budgetAmount == 0 && $expenseAmount == 0) continue;

                $budgetComparisonData[] = [
                    'name'       => $name,
                    'budget'     => $budgetAmount,
                    'expense'    => $expenseAmount,
                    'percentage' => $budgetAmount > 0 ? round(($expenseAmount / $budgetAmount) * 100) : 0,
                ];
            }
            // Urutkan berdasarkan Anggaran terbesar
            usort($budgetComparisonData, fn($a, $b) => $b['budget'] <=> $a['budget']);
        }

        // ==========================================================
        // [14] DATA DROPDOWN USER
        // ==========================================================
        $users = User::select('id', 'name')->orderBy('name')->get();

        // ==========================================================
        // [15] KIRIM KE VIEW
        // ==========================================================
        return view('dashboard', compact(
            'mode',
            'uid',
            'ySel',
            'mSel',
            'displayPeriod',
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
        ));
    }
}
