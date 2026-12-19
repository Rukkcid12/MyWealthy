<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;

class DashboardPeriod
{
    public static function resolve(array $input): array
    {
        $mode = $input['mode'] ?? 'month';
        $ySel = (int) ($input['y'] ?? now()->year);
        $mSel = (int) ($input['m'] ?? now()->month);

        if ($mode === 'year') {
            $start = Carbon::create($ySel, 1, 1)->startOfYear();
            $end   = (clone $start)->endOfYear();
            $label = "Tahun {$ySel}";
        } else {
            $start = Carbon::create($ySel, $mSel, 1)->startOfMonth();
            $end   = (clone $start)->endOfMonth();
            $label = $start->isoFormat('MMMM Y');
            $mode  = 'month';
        }

        return compact('mode', 'start', 'end', 'label', 'ySel', 'mSel');
    }
}
