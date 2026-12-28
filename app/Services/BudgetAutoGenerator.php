<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class BudgetAutoGenerator
{
    public function ensureCurrentMonth(): int
    {
        return $this->generate(CarbonImmutable::now('Asia/Jakarta')->startOfMonth());
    }

    /** Generate one month's budget from the 12 fully completed calendar months before it. */
    public function generate(CarbonInterface $month, bool $force = false): int
    {
        if (! Schema::hasTable('budget_generation_runs') || ! Schema::hasColumn('budgets', 'source')) {
            return 0;
        }

        $target = CarbonImmutable::instance($month)->startOfMonth();
        $key = ['year' => $target->year, 'month' => $target->month];
        if (! $force && DB::table('budget_generation_runs')->where($key)->exists()) {
            return 0;
        }

        $totals = DB::table('expenses')
            ->join('users', 'users.id', '=', 'expenses.user_id')
            ->join('expense_types', 'expense_types.id', '=', 'expenses.expense_type_id')
            ->whereNull('expenses.deleted_at')
            ->where('expenses.transaction_date', '>=', $target->subMonths(12)->toDateString())
            ->where('expenses.transaction_date', '<', $target->toDateString())
            ->selectRaw('expenses.user_id, expenses.expense_type_id, SUM(expenses.amount) AS total')
            ->groupBy('expenses.user_id', 'expenses.expense_type_id')
            ->get();

        return DB::transaction(function () use ($totals, $key, $force) {
            if (! $force && DB::table('budget_generation_runs')->where($key)->exists()) {
                return 0;
            }

            $now = now();
            $generated = 0;
            foreach ($totals as $total) {
                $identity = $key + [
                    'user_id' => (string) $total->user_id,
                    'expense_type_id' => (string) $total->expense_type_id,
                ];
                $amount = (int) round((float) $total->total / 12);
                $inserted = DB::table('budgets')->insertOrIgnore($identity + [
                    'amount' => $amount,
                    'source' => 'auto',
                    'deleted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($inserted) {
                    $generated++;
                    continue;
                }

                $generated += DB::table('budgets')->where($identity)
                    ->where('source', 'auto')->whereNull('deleted_at')
                    ->where('amount', '!=', $amount)
                    ->update(['amount' => $amount, 'updated_at' => $now]);
            }

            DB::table('budget_generation_runs')->insertOrIgnore($key + ['created_at' => $now, 'updated_at' => $now]);

            return $generated;
        });
    }
}
