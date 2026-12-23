<?php

namespace App\Observers;

use App\Models\Payable;
use App\Support\CurrentAmount;

class PayableObserver
{
    public function saved(Payable $payable): void
    {
        $previousAccountId = $payable->getOriginal('opening_balance_id');
        $payable->refreshStatus();
        CurrentAmount::syncMany([$previousAccountId, $payable->opening_balance_id]);
    }

    public function deleted(Payable $payable): void
    {
        CurrentAmount::sync((int) $payable->opening_balance_id);
    }
}
