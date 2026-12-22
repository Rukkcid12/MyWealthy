<?php

namespace App\Observers;

use App\Models\Income;
use App\Support\CurrentAmount;

class IncomeObserver
{
    public function saved(Income $m): void
    {
        CurrentAmount::syncMany([$m->getOriginal('opening_balance_id'), $m->opening_balance_id]);
    }
    public function deleted(Income $m): void
    {
        if ($m->opening_balance_id) CurrentAmount::sync($m->opening_balance_id);
    }
}
