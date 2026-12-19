<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

// Models
use App\Models\OpeningBalance;
use App\Models\Income;
use App\Models\Expense;
use App\Models\Budget;
use App\Models\ExpenseType;
use App\Models\User;
use App\Models\Receivable; // Piutang (transaction_date, loan_amount, status?)

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ------------------------------------------------------------------
        // [1] FILTERS & WAKTU
        // ------------------------------------------------------------------
        $mode    = $request->string('mode', 'month'); // 'date' | 'month' | 'year'
        $owner   = $request->input('owner', 'all');   // user_id atau 'all'
        $typeId  = $request->input('expense_type_filter', 'all');
        $mSel    = (int) $request->input('m', now()->month);
        $ySel    = (int) $request->input('y', now()->year);
        $perPage = (int) $request->input('page_size', 10);

        // Tentukan rentang periode aktif
        if ($mode === 'year') {
            $startDate = Carbon::create($ySel, 1, 1)->startOfYear();
            $endDate   = (clone $startDate)->endOfYear();
            $displayPeriod = "Tahun {$ySel}";
        } elseif ($mode === 'date') {
            $sd = $request->input('start_date') ?: now()->startOfMonth()->toDateString();
            $ed = $request->input('end_date')   ?: now()->endOfMonth()->toDateString();
            $startDate = Carbon::parse($sd)->startOfDay();
            $endDate   = Carbon::parse($ed)->endOfDay();
            $displayPeriod = $startDate->isoFormat('D MMM Y').' – '.$endDate->isoFormat('D MMM Y');
        } else {
            $startDate = Carbon::create($ySel, $mSel, 1)->startOfMonth();
            $endDate   = (clone $startDate)->endOfMonth();
            $displayPeriod = $startDate->isoFormat('MMMM Y');
            $mode = 'month';
        }

        // ------------------------------------------------------------------
        // [2] DETEKSI SKEMA BUDGET (kolom year/month vs period:date)
        // ------------------------------------------------------------------
        $budgetTable     = (new Budget)->getTable();
        $hasYearMonthCol = Schema::hasColumn($budgetTable, 'year') && Schema::hasColumn($budgetTable, 'month');
        $hasPeriodCol    = Schema::hasColumn($budgetTable, 'period');

        // ------------------------------------------------------------------
        // [3] BASE QUERIES + FILTERS (owner & jenis)
        // ------------------------------------------------------------------
        $obQ  = OpeningBalance::query(); // kas/bank
        $incQ = Income::query();         // pemasukan
        $expQ = Expense::query();        // pengeluaran
        $budQ = Budget::query();         // anggaran
        $rcvQ = Receivable::query();     // piutang

        if ($owner !== 'all') {
            $obQ->where('owner_id', $owner);
            $incQ->where('user_id', $owner);
            $expQ->where('user_id', $owner);
            if (Schema::hasColumn($budgetTable, 'user_id')) $budQ->where('user_id', $owner);
            elseif (Schema::hasColumn($budgetTable, 'owner_id')) $budQ->where('owner_id', $owner);
            $rcvQ->where('user_id', $owner);
        }
        if (!empty($typeId) && $typeId !== 'all') {
            $expQ->where('expense_type_id', $typeId);
            $budQ->where('expense_type_id', $typeId);
        }

        // ------------------------------------------------------------------
        // [4] KPI DASAR (periode aktif)
        // ------------------------------------------------------------------
        $totalBalance = (clone $obQ)->sum('current_amount'); // Kas/Bank saat ini
        $totalIncome  = (clone $incQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $totalExpense = (clone $expQ)->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');

        // ------------------------------------------------------------------
        // [5] BURN RATE & DAYS CASH ON HAND
        // ------------------------------------------------------------------
        $periodDays  = $startDate->diffInDays($endDate) + 1;
        $today       = now();
        $elapsedDays = ($today->between($startDate, $endDate)) ? ($startDate->diffInDays($today) + 1) : $periodDays;
        $elapsedDays = max(1, $elapsedDays);
        $burnRateDaily  = $totalExpense / $elapsedDays;                       // rata-rata OUT per hari
        $daysCashOnHand = $burnRateDaily > 0 ? (int) floor($totalBalance / $burnRateDaily) : null;
        
        // ---------------------------------------------------------------------
        // 5b) BURN RATE (BULANAN) & MONTHS CASH ON HAND
        //     Rata-rata pengeluaran per bulan dalam periode aktif.
        //     monthsInPeriod = jumlah bulan dari startDate..endDate (inklusif).
        // ---------------------------------------------------------------------
        
        if ($mode === 'month') {
        // Periode = 1 bulan yang dipilih
        $monthsInPeriod = 1;
        } elseif ($mode === 'year') {
            // Rata-rata YTD: jika tahun yang dipilih adalah tahun berjalan,
            // gunakan jumlah bulan yang sudah berjalan. Selain itu, 12 bulan penuh.
            $monthsInPeriod = ($ySel == now()->year) ? now()->month : 12;
        } else { // mode === 'date'
            // Hitung jumlah bulan inklusif pada rentang tanggal
            $startMonth = $startDate->copy()->startOfMonth();
            $endMonth   = $endDate->copy()->startOfMonth();
            $monthsInPeriod = $startMonth->diffInMonths($endMonth) + 1;
        }
        
        $monthsInPeriod   = max(1, (int) $monthsInPeriod);
        $burnRateMonthly  = $totalExpense / $monthsInPeriod;
        $monthsCashOnHand = $burnRateMonthly > 0 ? (int) floor($totalBalance / $burnRateMonthly) : null;

        // ------------------------------------------------------------------
        // [6] NET WORTH (Kas/Bank + Piutang Aktif − Hutang Aktif)
        //      - Piutang aktif: receivables.status ∈ [aktif, active, open, running, unpaid, outstanding] (jika ada kolom)
        //      - Hutang aktif:  deteksi tabel hutang & kolom jumlah lalu filter status yg mirip di atas (jika ada)
        // ------------------------------------------------------------------
        $assetsCash = $totalBalance;

        // Piutang aktif
        $assetsReceivableQ = (clone $rcvQ);
        $rcvTable = (new Receivable)->getTable();
        if (Schema::hasColumn($rcvTable, 'status')) {
            $activeStatuses = ['aktif','active','open','running','unpaid','outstanding'];
            $assetsReceivableQ->whereIn('status', $activeStatuses);
        }
        $assetsReceivable = (float) $assetsReceivableQ->sum('loan_amount');

        // Hutang aktif (deteksi tabel & kolom)
        $candidateDebtTables = ['payables','debts','hutang','loans','borrowings'];
        $debtTable = null;
        foreach ($candidateDebtTables as $t) { if (Schema::hasTable($t)) { $debtTable = $t; break; } }
        $totalDebt = 0.0;
        if ($debtTable) {
            $amountCols = ['loan_amount','amount','nominal','total','nilai'];
            $statusCols = ['status'];
            $amountCol = null;
            foreach ($amountCols as $c) { if (Schema::hasColumn($debtTable, $c)) { $amountCol = $c; break; } }
            if ($amountCol) {
                $debtQ = DB::table($debtTable);
                // filter owner jika ada kolom
                if ($owner !== 'all') {
                    if (Schema::hasColumn($debtTable, 'user_id'))  $debtQ->where('user_id', $owner);
                    elseif (Schema::hasColumn($debtTable, 'owner_id')) $debtQ->where('owner_id', $owner);
                }
                // filter status aktif jika ada
                foreach ($statusCols as $sc) {
                    if (Schema::hasColumn($debtTable, $sc)) {
                        $activeStatuses = ['aktif','active','open','running','unpaid','outstanding'];
                        $debtQ->whereIn($sc, $activeStatuses);
                        break;
                    }
                }
                $totalDebt = (float) $debtQ->sum($amountCol);
            }
        }

        $netWorth = $assetsCash + $assetsReceivable - $totalDebt;

        // ------------------------------------------------------------------
        // [7] CHART 1 — Monitoring Cash In & Cash Out (+ Piutang)
        // ------------------------------------------------------------------
        $labels           = [];
        $seriesIncome     = [];  // pemasukan
        $seriesExpense    = [];  // pengeluaran
        $seriesReceivable = [];  // piutang (penyaluran loan_amount)

        if ($mode === 'year') {
            $incAgg = (clone $incQ)
                ->selectRaw("strftime('%m', transaction_date) as m, SUM(amount) as total")
                ->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total','m');

            $expAgg = (clone $expQ)
                ->selectRaw("strftime('%m', transaction_date) as m, SUM(amount) as total")
                ->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total','m');

            $rcvAgg = (clone $rcvQ)
                ->selectRaw("strftime('%m', transaction_date) as m, SUM(loan_amount) as total")
                ->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total','m');

            for ($m = 1; $m <= 12; $m++) {
                $labels[]           = Carbon::create($ySel, $m, 1)->isoFormat('MMM');
                $seriesIncome[]     = (int)($incAgg[$m] ?? 0);
                $seriesExpense[]    = (int)($expAgg[$m] ?? 0);
                $seriesReceivable[] = (int)($rcvAgg[$m] ?? 0);
            }
        } else {
            $period = CarbonPeriod::create($startDate, $endDate);

            $incAgg = (clone $incQ)
                ->selectRaw('DATE(transaction_date) as d, SUM(amount) as total')
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('d')->pluck('total','d');

            $expAgg = (clone $expQ)
                ->selectRaw('DATE(transaction_date) as d, SUM(amount) as total')
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('d')->pluck('total','d');

            $rcvAgg = (clone $rcvQ)
                ->selectRaw('DATE(transaction_date) as d, SUM(loan_amount) as total')
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('d')->pluck('total','d');

            foreach ($period as $d) {
                $labels[]           = $d->isoFormat('D'); // 1..31
                $seriesIncome[]     = (int)($incAgg[$d->toDateString()] ?? 0);
                $seriesExpense[]    = (int)($expAgg[$d->toDateString()] ?? 0);
                $seriesReceivable[] = (int)($rcvAgg[$d->toDateString()] ?? 0);
            }
        }

        // ------------------------------------------------------------------
        // [8] CHART 2 — Monitoring Piutang & Hutang (pakai label sama)
        // ------------------------------------------------------------------
        $seriesDebt = array_fill(0, count($labels), 0); // default nol
        if ($debtTable) {
            // cari kolom tanggal & jumlah agar bisa agregasi
            $dateCols   = ['tanggal_hutang','transaction_date','transaction_date','pay_date','period','date','created_at'];
            $amountCols = ['loan_amount','amount','nominal','total','nilai'];
            $dateCol = null; $amountCol = null;
            foreach ($dateCols as $c)   { if (Schema::hasColumn($debtTable, $c)) { $dateCol = $c; break; } }
            foreach ($amountCols as $c) { if (Schema::hasColumn($debtTable, $c)) { $amountCol = $c; break; } }

            if ($dateCol && $amountCol) {
                $debtQ = DB::table($debtTable);
                if ($owner !== 'all') {
                    if (Schema::hasColumn($debtTable, 'user_id'))  $debtQ->where('user_id', $owner);
                    elseif (Schema::hasColumn($debtTable, 'owner_id')) $debtQ->where('owner_id', $owner);
                }
                if ($mode === 'year') {
                    $debtAgg = (clone $debtQ)
                        ->selectRaw("MONTH($dateCol) as m, SUM($amountCol) as total")
                        ->whereYear($dateCol, $ySel)->groupBy('m')->pluck('total','m');
                    $seriesDebt = [];
                    for ($m=1;$m<=12;$m++) $seriesDebt[] = (int)($debtAgg[$m] ?? 0);
                } else {
                    $debtAgg = (clone $debtQ)
                        ->selectRaw("DATE($dateCol) as d, SUM($amountCol) as total")
                        ->whereBetween($dateCol, [$startDate, $endDate])
                        ->groupBy('d')->pluck('total','d');
                    $seriesDebt = [];
                    $period = CarbonPeriod::create($startDate, $endDate);
                    foreach ($period as $d) $seriesDebt[] = (int)($debtAgg[$d->toDateString()] ?? 0);
                }
            }
        }

        // ------------------------------------------------------------------
        // [9] LINE — Budget (bulanan) vs Kumulatif In/Out (YTD)
        // ------------------------------------------------------------------
        $monthLineLabels  = [];
        $monthLineBudget  = [];
        $monthLineCumInc  = [];
        $monthLineCumExp  = [];

        $incYear = (clone $incQ)
            ->selectRaw("strftime('%m', transaction_date) as m, SUM(amount) as total")
            ->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total','m');

        $expYear = (clone $expQ)
            ->selectRaw("strftime('%m', transaction_date) as m, SUM(amount) as total")
            ->whereYear('transaction_date', $ySel)->groupBy('m')->pluck('total','m');

        if ($hasYearMonthCol) {
            $budYear = (clone $budQ)
                ->selectRaw('month as m, SUM(amount) as total')
                ->where('year', $ySel)->groupBy('m')->pluck('total','m');
        } else {
            $budYear = (clone $budQ)
                ->selectRaw("strftime('%m', period) as m, SUM(amount) as total")
                ->whereYear('period', $ySel)->groupBy('m')->pluck('total','m');
        }

        $cumIn = 0; $cumOut = 0;
        for ($m = 1; $m <= 12; $m++) {
            $monthLineLabels[] = Carbon::create($ySel,$m,1)->isoFormat('MMM');
            $monthLineBudget[] = (int)($budYear[$m] ?? 0);
            $cumIn  += (int)($incYear[$m] ?? 0);
            $cumOut += (int)($expYear[$m] ?? 0);
            $monthLineCumInc[] = $cumIn;
            $monthLineCumExp[] = $cumOut;
        }

        // ------------------------------------------------------------------
        // [10] HEATMAP (mode Bulan) — total expense per hari
        // ------------------------------------------------------------------
        $heatmap = [];
        $heatmapMeta = [
            'year'         => $ySel,
            'month'        => $mSel,
            'firstWeekday' => (int) Carbon::create($ySel,$mSel,1)->dayOfWeek, // FIX: Minggu = 0
            'days'         => $startDate->daysInMonth,
        ];
        if ($mode === 'month') {
            $expPerDay = (clone $expQ)
                ->selectRaw('DATE(transaction_date) as d, SUM(amount) as total')
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->groupBy('d')->pluck('total','d');
            for ($day=1; $day <= $startDate->daysInMonth; $day++) {
                $dateStr = Carbon::create($ySel,$mSel,$day)->toDateString();
                $heatmap[] = ['day'=>$day, 'value'=>(int)($expPerDay[$dateStr] ?? 0)];
            }
        }

        // ------------------------------------------------------------------
        // [11] PIE — Komposisi saldo akun (positif saja)
        // ------------------------------------------------------------------
        $pie = OpeningBalance::query()
            ->when($owner !== 'all', fn($q)=>$q->where('owner_id',$owner))
            ->select('name','current_amount')
            ->where('current_amount','>',0)->orderByDesc('current_amount')->get();
        $pieLabels = $pie->pluck('name')->values();
        $pieValues = $pie->pluck('current_amount')->map(fn($v)=>(float)$v)->values();

        // ------------------------------------------------------------------
        // [12] DATA FILTER (owner, expense type)
        // ------------------------------------------------------------------
        try {
            $owners = User::whereHas('openingBalances')->get(['id','name']);
            if ($owners->isEmpty()) $owners = User::get(['id','name']);
        } catch (\Throwable $e) {
            $owners = User::get(['id','name']);
        }
        $expenseTypesForFilter = ExpenseType::orderBy('name')->get();

        // ------------------------------------------------------------------
        // [13] KIRIM KE VIEW
        // ------------------------------------------------------------------
        return view('dashboard', compact(
            // KPI + info
            'displayPeriod','totalBalance','totalIncome','totalExpense',
            'burnRateDaily','daysCashOnHand',
            'burnRateMonthly','monthsCashOnHand',
            'netWorth','assetsCash','assetsReceivable','totalDebt',

            // Chart 1
            'labels','seriesIncome','seriesExpense','seriesReceivable',

            // Chart 2
            'seriesDebt',

            // Line
            'monthLineLabels','monthLineBudget','monthLineCumInc','monthLineCumExp','ySel',

            // Heatmap
            'heatmap','heatmapMeta','mode','mSel',

            // Pie
            'pieLabels','pieValues',

            // Filters
            'owners','owner','expenseTypesForFilter','perPage'
        ));
    }
}
