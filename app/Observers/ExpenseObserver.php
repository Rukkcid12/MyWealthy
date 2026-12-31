<?php

namespace App\Observers;

use App\Models\Expense;
use App\Services\BudgetAutoGenerator;
use App\Support\CurrentAmount;

class ExpenseObserver
{
    public function saved(Expense $m): void
    {
        CurrentAmount::syncMany([$m->getOriginal('opening_balance_id'), $m->opening_balance_id]);
        if ($m->wasRecentlyCreated || $m->wasChanged(['user_id', 'expense_type_id', 'transaction_date', 'amount', 'deleted_at'])) {
            app(BudgetAutoGenerator::class)->refreshForExpense($m);
        }
    }
    public function deleted(Expense $m): void
    {
        if ($m->opening_balance_id) CurrentAmount::sync($m->opening_balance_id);
        app(BudgetAutoGenerator::class)->refreshForExpense($m);
    }
}
