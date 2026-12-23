<?php

namespace App\Observers;

use App\Models\CashReceipt;
use App\Models\Receivable;
use App\Support\CurrentAmount;

class CashReceiptObserver
{
    public function saved(CashReceipt $receipt): void
    {
        $this->sync($receipt);
    }

    public function deleted(CashReceipt $receipt): void
    {
        $this->sync($receipt);
    }

    private function sync(CashReceipt $receipt): void
    {
        $ids = array_unique(array_filter(array_map('intval', [
            $receipt->getOriginal('receivable_id'), $receipt->receivable_id,
        ])));
        sort($ids);
        foreach ($ids as $id) {
            Receivable::find($id)?->refreshSettlement();
        }
        CurrentAmount::syncMany([
            $receipt->getOriginal('opening_balance_id'), $receipt->opening_balance_id,
        ]);
    }
}
