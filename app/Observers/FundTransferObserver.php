<?php

namespace App\Observers;

use App\Models\FundTransfer;
use App\Support\CurrentAmount;

class FundTransferObserver
{
    public function saved(FundTransfer $m): void
    {
        if ($m->from_opening_balance_id) CurrentAmount::sync($m->from_opening_balance_id);
        if ($m->to_opening_balance_id)   CurrentAmount::sync($m->to_opening_balance_id);
    }

    public function deleted(FundTransfer $m): void
    {
        if ($m->from_opening_balance_id) CurrentAmount::sync($m->from_opening_balance_id);
        if ($m->to_opening_balance_id)   CurrentAmount::sync($m->to_opening_balance_id);
    }
}
