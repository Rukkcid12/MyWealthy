<?php

namespace App\Observers;

use App\Models\Expense;
use App\Support\CurrentAmount;

class ExpenseObserver
{
    public function saved(Expense $m): void
    {
        CurrentAmount::syncMany([$m->getOriginal('opening_balance_id'), $m->opening_balance_id]);
    }
    public function deleted(Expense $m): void
    {
        if ($m->opening_balance_id) CurrentAmount::sync($m->opening_balance_id);
    }
}
