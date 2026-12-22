<?php

namespace App\Observers;

use App\Models\FundTransfer;
use App\Support\CurrentAmount;

class FundTransferObserver
{
    public function saved(FundTransfer $m): void
    {
        CurrentAmount::syncMany([
            $m->getOriginal('from_opening_balance_id'),
            $m->getOriginal('to_opening_balance_id'),
            $m->from_opening_balance_id,
            $m->to_opening_balance_id,
        ]);
    }

    public function deleted(FundTransfer $m): void
    {
        CurrentAmount::syncMany([$m->from_opening_balance_id, $m->to_opening_balance_id]);
    }
}
