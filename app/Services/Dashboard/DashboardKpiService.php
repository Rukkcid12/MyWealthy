<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\OpeningBalance;
use App\Models\Income;
use App\Models\Expense;
use App\Models\Receivable;

class DashboardKpiService
{
    public static function build($start, $end, $owner = 'all'): array
    {
        // BASE QUERY
        $obQ  = OpeningBalance::query();
        $incQ = Income::query();
        $expQ = Expense::query();
        $rcvQ = Receivable::query();

        if ($owner !== 'all') {
            $obQ->where('owner_id', $owner);
            $incQ->where('user_id', $owner);
            $expQ->where('user_id', $owner);
            $rcvQ->where('user_id', $owner);
        }

        // SALDO (GROUND TRUTH)
        $totalBalance = (float) $obQ->sum('current_amount');

        // MUTASI
        $totalIncome  = (float) $incQ->whereBetween('transaction_date', [$start, $end])->sum('amount');
        $totalExpense = (float) $expQ->whereBetween('transaction_date', [$start, $end])->sum('amount');

        // BURN RATE
        $days = max(1, $start->diffInDays($end) + 1);
        $burnRateDaily = $totalExpense / $days;
        $burnRateMonthly = $totalExpense;

        $daysCashOnHand   = $burnRateDaily > 0 ? floor($totalBalance / $burnRateDaily) : null;
        $monthsCashOnHand = $burnRateMonthly > 0 ? floor($totalBalance / $burnRateMonthly) : null;

        // PIUTANG AKTIF
        if (Schema::hasColumn('receivables', 'status')) {
            $rcvQ->whereIn('status', ['aktif', 'active', 'open', 'unpaid', 'outstanding']);
        }
        $assetsReceivable = (float) $rcvQ->sum('loan_amount');

        // HUTANG AKTIF (AUTO DETECT)
        $totalDebt = 0;
        foreach (['payables', 'debts', 'hutang', 'loans'] as $tbl) {
            if (Schema::hasTable($tbl)) {
                foreach (['amount', 'loan_amount', 'pokok', 'total', 'nominal'] as $col) {
                    if (Schema::hasColumn($tbl, $col)) {
                        $totalDebt = (float) DB::table($tbl)->sum($col);
                        break 2;
                    }
                }
            }
        }

        $netWorth = $totalBalance + $assetsReceivable - $totalDebt;

        return compact(
            'totalBalance',
            'totalIncome',
            'totalExpense',
            'burnRateDaily',
            'burnRateMonthly',
            'daysCashOnHand',
            'monthsCashOnHand',
            'assetsReceivable',
            'totalDebt',
            'netWorth'
        );
    }
}
