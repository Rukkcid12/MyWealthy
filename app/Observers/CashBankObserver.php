<?php

namespace App\Observers;

use App\Models\CashBank;
use App\Models\OpeningBalance;
use App\Support\CurrentAmount;
use Illuminate\Support\Facades\DB;

class CashBankObserver
{
    public function updated(CashBank $bank): void
    {
        if (! $bank->wasChanged(['bank_name', 'bank_id', 'user_id'])) return;

        $accountIds = OpeningBalance::query()->where('bank_id', $bank->id)->pluck('id')->all();
        if ($bank->wasChanged('bank_name')) {
            DB::table('opening_balances')->where('bank_id', $bank->id)->update(['name' => $bank->bank_name]);
        }
        CurrentAmount::syncMany($accountIds);
    }
}
