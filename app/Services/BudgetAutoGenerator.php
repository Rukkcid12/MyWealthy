<?php

namespace App\Services;

use App\Models\Expense;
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

    /** Restore automatic calculation for one user's category without changing manual budgets elsewhere. */
    public function restoreAutomatic(CarbonInterface $month, string $userId, string $typeId): void
    {
        $target = CarbonImmutable::instance($month)->startOfMonth();
        $identity = [
            'user_id' => $userId,
            'expense_type_id' => $typeId,
            'year' => $target->year,
            'month' => $target->month,
        ];

        // Future months have no completed 12-month window yet.
        if ($target->gt(CarbonImmutable::now('Asia/Jakarta')->startOfMonth())) {
            DB::table('budgets')->where($identity)->delete();

            return;
        }

        $history = DB::table('expenses')
            ->where('user_id', $userId)
            ->where('expense_type_id', $typeId)
            ->whereNull('deleted_at')
            ->where('transaction_date', '>=', $target->subMonths(12)->toDateString())
            ->where('transaction_date', '<', $target->toDateString())
            ->selectRaw('COUNT(*) AS entries, SUM(amount) AS total')
            ->first();

        if (! $history || (int) $history->entries === 0) {
            DB::table('budgets')->where($identity)->delete();

            return;
        }

        DB::table('budgets')->upsert([$identity + [
            'amount' => (int) round((float) $history->total / 12),
            'source' => 'auto',
            'deleted_at' => null,
            'updated_at' => now(),
            'created_at' => now(),
        ]], ['user_id', 'year', 'month', 'expense_type_id'], ['amount', 'source', 'deleted_at', 'updated_at']);
    }

    /** Refresh only generated or existing automatic budgets affected by an expense change. */
    public function refreshForExpense(Expense $expense): int
    {
        if (! Schema::hasTable('budget_generation_runs') || ! Schema::hasColumn('budgets', 'source')) {
            return 0;
        }

        $identities = [];
        foreach ([
            [$expense->getOriginal('user_id'), $expense->getOriginal('expense_type_id'), $expense->getOriginal('transaction_date')],
            [$expense->user_id, $expense->expense_type_id, $expense->transaction_date],
        ] as [$userId, $typeId, $date]) {
            if (! $userId || ! $typeId || ! $date) continue;
            $month = CarbonImmutable::parse((string) $date, 'Asia/Jakarta')->startOfMonth();
            $identities[$userId.':'.$typeId.':'.$month->format('Y-m')] = [(string) $userId, (string) $typeId, $month];
        }

        if ($identities === []) return 0;

        return DB::transaction(function () use ($identities) {
            $changed = 0;
            foreach ($identities as [$userId, $typeId, $expenseMonth]) {
                $changed += $this->refreshAffectedMonths($userId, $typeId, $expenseMonth);
            }

            return $changed;
        });
    }

    private function refreshAffectedMonths(string $userId, string $typeId, CarbonImmutable $expenseMonth): int
    {
        $first = $expenseMonth->addMonth();
        $last = $expenseMonth->addMonths(12)->min(CarbonImmutable::now('Asia/Jakarta')->startOfMonth());
        if ($first->gt($last)) return 0;

        $generated = DB::table('budget_generation_runs')
            ->whereBetween('year', [$first->year, $last->year])
            ->get(['year', 'month'])
            ->keyBy(fn ($row) => sprintf('%04d-%02d', $row->year, $row->month));
        $budgets = DB::table('budgets')
            ->where('user_id', $userId)
            ->where('expense_type_id', $typeId)
            ->whereBetween('year', [$first->year, $last->year])
            ->get(['id', 'year', 'month', 'amount', 'source', 'deleted_at'])
            ->keyBy(fn ($row) => sprintf('%04d-%02d', $row->year, $row->month));

        $changed = 0;
        for ($target = $first; $target->lte($last); $target = $target->addMonth()) {
            $key = $target->format('Y-m');
            $existing = $budgets->get($key);
            if ($existing && $existing->source !== 'auto') continue;
            if (! $existing && ! $generated->has($key)) continue;

            $history = DB::table('expenses')
                ->where('user_id', $userId)
                ->where('expense_type_id', $typeId)
                ->whereNull('deleted_at')
                ->where('transaction_date', '>=', $target->subMonths(12)->toDateString())
                ->where('transaction_date', '<', $target->toDateString())
                ->selectRaw('COUNT(*) AS entries, SUM(amount) AS total')
                ->first();

            if (! $history || (int) $history->entries === 0) {
                if ($existing) {
                    $changed += DB::table('budgets')->where('id', $existing->id)
                        ->where('source', 'auto')->delete();
                }
                continue;
            }

            $amount = (int) round((float) $history->total / 12);
            if ($existing) {
                if ($existing->deleted_at === null && (int) round((float) $existing->amount) === $amount) continue;
                $changed += DB::table('budgets')->where('id', $existing->id)
                    ->where('source', 'auto')
                    ->update(['amount' => $amount, 'deleted_at' => null, 'updated_at' => now()]);
            } else {
                $changed += DB::table('budgets')->insertOrIgnore([
                    'user_id' => $userId,
                    'expense_type_id' => $typeId,
                    'year' => $target->year,
                    'month' => $target->month,
                    'amount' => $amount,
                    'source' => 'auto',
                    'deleted_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $changed;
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
