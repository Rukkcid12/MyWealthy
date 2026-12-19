<?php

namespace App\Observers;

use App\Models\BalanceAdjustment;
use App\Support\CurrentAmount;

class BalanceAdjustmentObserver
{
    public function saved(BalanceAdjustment $m): void
    {
        if ($m->opening_balance_id) {
            CurrentAmount::sync($m->opening_balance_id);
        }
    }

    public function deleted(BalanceAdjustment $m): void
    {
        if ($m->opening_balance_id) {
            CurrentAmount::sync($m->opening_balance_id);
        }
    }
}
