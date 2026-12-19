<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\OpeningBalance;

class DashboardDailyBalanceService
{
    /**
     * Build derived daily balance (read-only)
     */
    public static function build($start, $end, array $netCashflow, $owner = 'all'): array
    {
        // ==================================================
        // 1. Ambil saldo TERKINI (ground truth)
        // ==================================================
        $balanceQ = OpeningBalance::query();

        if ($owner !== 'all') {
            $balanceQ->where('owner_id', $owner);
        }

        $currentBalance = (float) $balanceQ->sum('current_amount');

        // ==================================================
        // 2. Bangun saldo harian mundur ke belakang
        // ==================================================
        $dates    = [];
        $balances = [];

        $runningBalance = $currentBalance;

        // Iterasi mundur dari tanggal akhir ke awal
        $currentDate = $end->copy();

        while ($currentDate->gte($start)) {

            $key = $currentDate->toDateString();

            $dates[]    = $currentDate->isoFormat('D MMM');
            $balances[] = $runningBalance;

            // Kurangi net cashflow hari itu
            $runningBalance -= $netCashflow[$key] ?? 0;

            $currentDate->subDay();
        }

        // ==================================================
        // 3. Balik urutan supaya chart kiri → kanan
        // ==================================================
        return [
            'labels'  => array_reverse($dates),
            'values'  => array_reverse($balances),
            'current' => $currentBalance,
        ];
    }
}
