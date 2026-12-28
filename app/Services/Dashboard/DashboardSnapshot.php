<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class DashboardSnapshot
{
    public static function accounts(Builder $query, Carbon $end): array
    {
        $accounts = (clone $query)->get(['id', 'name', 'opening_amount', 'current_amount', 'effective_date']);
        if ($accounts->isEmpty()) {
            return [];
        }

        $ids = $accounts->pluck('id')->all();
        $journalAccounts = DB::table('bank_tran')->whereIn('opening_balance_id', $ids)
            ->distinct()->pluck('opening_balance_id')->map(fn ($id) => (int) $id)->all();
        $journalBalances = DB::table('bank_tran')->whereIn('opening_balance_id', $ids)
            ->where('transaction_date', '<=', $end->toDateString())
            ->selectRaw('opening_balance_id, SUM(nominal) AS balance')
            ->groupBy('opening_balance_id')->pluck('balance', 'opening_balance_id');

        return $accounts->map(function ($account) use ($journalAccounts, $journalBalances, $end) {
            $hasJournal = in_array((int) $account->id, $journalAccounts, true);
            $balance = $hasJournal
                ? (float) ($journalBalances[$account->id] ?? 0)
                : (substr((string) $account->effective_date, 0, 10) <= $end->toDateString()
                    ? (float) ($end->isToday() || $end->isFuture() ? $account->current_amount : $account->opening_amount)
                    : 0);

            return ['name' => $account->name, 'balance' => round($balance, 2)];
        })->all();
    }

    public static function outstanding(Builder $query, string $paymentTable, string $foreignKey, Carbon $end): float
    {
        $parents = (clone $query)->whereNull('deleted_at')
            ->where('transaction_date', '<=', $end->toDateString())
            ->get(['id', 'loan_amount', 'payment_amount']);
        if ($parents->isEmpty()) {
            return 0;
        }

        $paid = DB::table($paymentTable)->whereIn($foreignKey, $parents->pluck('id')->all())
            ->whereNull('deleted_at')->where('paid_at', '<=', $end->toDateString())
            ->selectRaw("{$foreignKey}, SUM(amount) AS total")
            ->groupBy($foreignKey)->pluck('total', $foreignKey);
        $withSettlements = DB::table($paymentTable)->whereIn($foreignKey, $parents->pluck('id')->all())
            ->whereNull('deleted_at')->distinct()->pluck($foreignKey)->map(fn ($id) => (int) $id)->all();

        return round((float) $parents->sum(function ($parent) use ($paid, $withSettlements, $end) {
            $paidAmount = (float) ($paid[$parent->id] ?? 0);
            if (! in_array((int) $parent->id, $withSettlements, true) && ($end->isToday() || $end->isFuture())) {
                $paidAmount = (float) $parent->payment_amount;
            }

            return max(0, (float) $parent->loan_amount - $paidAmount);
        }), 2);
    }
}
