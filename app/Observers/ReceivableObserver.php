<?php

namespace App\Observers;

use App\Models\Receivable;
use App\Support\CurrentAmount;

class ReceivableObserver
{
    public function saved(Receivable $receivable): void
    {
        $previousAccountId = $receivable->getOriginal('opening_balance_id');
        $receivable->refreshSettlement();
        CurrentAmount::syncMany([$previousAccountId, $receivable->opening_balance_id]);
    }

    public function deleted(Receivable $receivable): void
    {
        CurrentAmount::sync((int) $receivable->opening_balance_id);
    }
}
