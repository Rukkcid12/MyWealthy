<?php

namespace App\Observers;

use App\Models\OpeningBalance;
use App\Support\CurrentAmount;

class OpeningBalanceObserver
{
    public function saved(OpeningBalance $account): void
    {
        CurrentAmount::sync((int) $account->id);
    }

    public function deleted(OpeningBalance $account): void
    {
        CurrentAmount::sync((int) $account->id);
    }
}
