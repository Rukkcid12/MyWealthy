<?php

namespace App\Observers;

use App\Models\Payable;
use App\Models\Payment;
use App\Support\CurrentAmount;

class PaymentObserver
{
    public function saved(Payment $payment): void
    {
        $this->sync($payment);
    }

    public function deleted(Payment $payment): void
    {
        $this->sync($payment);
    }

    private function sync(Payment $payment): void
    {
        $ids = array_unique(array_filter(array_map('intval', [
            $payment->getOriginal('payable_id'), $payment->payable_id,
        ])));
        sort($ids);
        foreach ($ids as $id) {
            Payable::find($id)?->refreshStatus();
        }
        CurrentAmount::syncMany([
            $payment->getOriginal('opening_balance_id'), $payment->opening_balance_id,
        ]);
    }
}
