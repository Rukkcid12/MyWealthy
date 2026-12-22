<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Rebuilds the bank journal and monthly balances from the existing transaction tables. */
final class BankLedger
{
    public static function available(): bool
    {
        return Schema::hasTable('bank_tran') && Schema::hasTable('bank_balance');
    }

    public static function rebuildAccount(int $accountId): ?string
    {
        if (! self::available()) return null;

        return DB::transaction(function () use ($accountId) {
            $account = DB::table('opening_balances')->where('id', $accountId)->lockForUpdate()->first();
            if (! $account) {
                DB::table('bank_tran')->where('opening_balance_id', $accountId)->delete();
                DB::table('bank_balance')->where('opening_balance_id', $accountId)->delete();
                return null;
            }

            $bank = DB::table('cashbank')->where('id', $account->bank_id)->first();
            $ownerId = (int) ($bank->user_id ?? $account->user_id);
            $ownerName = DB::table('users')->where('id', $ownerId)->value('name') ?? 'Pengguna tidak ditemukan';
            $snapshot = [
                'opening_balance_id' => (int) $account->id,
                'bank_id' => (int) $account->bank_id,
                'bank_name' => $bank->bank_name ?? $account->name,
                'account_number' => $bank->bank_id ?? '',
                'user_id' => $ownerId,
                'owner_name' => $ownerName,
            ];

            $rows = self::sourceRows($account, $snapshot);
            $now = now();
            $keys = array_column($rows, 'source_key');
            $existing = DB::table('bank_tran')->where('opening_balance_id', $accountId)->pluck('source_key')->all();
            foreach (array_chunk(array_diff($existing, $keys), 500) as $stale) {
                DB::table('bank_tran')->where('opening_balance_id', $accountId)->whereIn('source_key', $stale)->delete();
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                $values = array_map(fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now], $chunk);
                DB::table('bank_tran')->upsert($values, ['opening_balance_id', 'source_key'], [
                    'bank_id', 'bank_name', 'account_number', 'user_id', 'owner_name',
                    'transaction_type', 'nominal', 'transaction_date', 'entry_at',
                    'description', 'source_table', 'source_id', 'leg', 'updated_at',
                ]);
            }

            DB::table('bank_balance')->where('opening_balance_id', $accountId)->delete();
            foreach (array_chunk(self::monthlyRows($rows, $snapshot, $now), 500) as $chunk) {
                DB::table('bank_balance')->insert($chunk);
            }

            $total = array_sum(array_map(fn ($row) => self::cents($row['nominal']), $rows));
            $balance = self::money($total);
            DB::table('opening_balances')->where('id', $accountId)->update([
                'current_amount' => $balance,
                'updated_at' => $now,
            ]);

            return $balance;
        });
    }

    private static function sourceRows(object $account, array $snapshot): array
    {
        $rows = [];
        $append = function (string $table, object $source, string $leg, string $type, int $signedCents, string $date, ?string $description = null) use (&$rows, $snapshot): void {
            $rows[] = $snapshot + [
                'transaction_type' => $type,
                'nominal' => self::money($signedCents),
                'transaction_date' => $date,
                'entry_at' => $source->created_at ?: $date.' 00:00:00',
                'description' => $description ?? '',
                'source_table' => $table,
                'source_id' => (int) $source->id,
                'leg' => $leg,
                'source_key' => $table.':'.$source->id.':'.$leg,
            ];
        };

        $append('opening_balances', $account, 'main', 'SA', self::cents($account->opening_amount),
            substr((string) $account->effective_date, 0, 10), (string) ($account->notes ?? ''));

        foreach (DB::table('balances_adjustments')->where('opening_balance_id', $account->id)->whereNull('deleted_at')->get() as $row) {
            $plus = $row->direction === 'plus';
            $append('balances_adjustments', $row, 'main', $plus ? 'PT' : 'PK',
                self::cents($row->amount) * ($plus ? 1 : -1), $row->adjustment_date, (string) ($row->reason ?? ''));
        }

        foreach ([
            ['incomes', 'TM', 'amount', 'transaction_date', 'description', 1],
            ['expenses', 'TK', 'amount', 'transaction_date', 'description', -1],
            ['receivables', 'PG', 'loan_amount', 'transaction_date', 'comment', -1],
            ['payables', 'HM', 'loan_amount', 'transaction_date', 'comment', 1],
        ] as [$table, $type, $amount, $date, $description, $sign]) {
            $query = DB::table($table)->where(function ($query) use ($account) {
                $query->where('opening_balance_id', $account->id)
                    ->orWhere(function ($query) use ($account) {
                        $query->whereNull('opening_balance_id')->where('bank_id', $account->bank_id);
                    });
            });
            if (Schema::hasColumn($table, 'deleted_at')) $query->whereNull('deleted_at');
            foreach ($query->get() as $row) {
                $append($table, $row, 'main', $type, self::cents($row->{$amount}) * $sign,
                    $row->{$date}, (string) ($row->{$description} ?? ''));
            }
        }

        $ownerByAccount = DB::table('opening_balances as ob')
            ->leftJoin('cashbank as bank', 'bank.id', '=', 'ob.bank_id')
            ->select('ob.id', DB::raw('COALESCE(bank.user_id, ob.user_id) as owner_id'))
            ->pluck('owner_id', 'id');
        $transfers = DB::table('fund_transfers')->where(function ($query) use ($account) {
            $query->where('from_opening_balance_id', $account->id)->orWhere('to_opening_balance_id', $account->id);
        })->get();
        foreach ($transfers as $row) {
            $sameOwner = (string) ($ownerByAccount[$row->from_opening_balance_id] ?? '')
                === (string) ($ownerByAccount[$row->to_opening_balance_id] ?? '');
            $out = (int) $row->from_opening_balance_id === (int) $account->id;
            $append('fund_transfers', $row, $out ? 'out' : 'in', $sameOwner ? 'PD' : 'TF',
                self::cents($row->amount) * ($out ? -1 : 1), $row->transaction_date, (string) ($row->description ?? ''));
        }

        foreach ([
            ['payments', 'HK', -1],
            ['cash_receipts', 'PM', 1],
        ] as [$table, $type, $sign]) {
            $query = DB::table($table)->where('opening_balance_id', $account->id);
            if (Schema::hasColumn($table, 'deleted_at')) $query->whereNull('deleted_at');
            foreach ($query->get() as $row) {
                $append($table, $row, 'main', $type, self::cents($row->amount) * $sign,
                    $row->paid_at, (string) ($row->note ?: ($row->reference ?? '')));
            }
        }

        return $rows;
    }

    private static function monthlyRows(array $rows, array $snapshot, $now): array
    {
        $months = [];
        foreach ($rows as $row) {
            $key = substr($row['transaction_date'], 0, 7);
            $months[$key] ??= ['sa' => 0, 'in' => 0, 'out' => 0];
            $cents = self::cents($row['nominal']);
            if ($row['transaction_type'] === 'SA') $months[$key]['sa'] += $cents;
            elseif ($cents >= 0) $months[$key]['in'] += $cents;
            else $months[$key]['out'] -= $cents;
        }

        $first = CarbonImmutable::parse(min(array_keys($months)).'-01')->startOfMonth();
        $last = CarbonImmutable::parse(max(array_keys($months)).'-01')->startOfMonth();
        $today = CarbonImmutable::now()->startOfMonth();
        if ($last->lessThan($today)) $last = $today;
        $carry = 0;
        $result = [];
        for ($month = $first; $month->lessThanOrEqualTo($last); $month = $month->addMonth()) {
            $data = $months[$month->format('Y-m')] ?? ['sa' => 0, 'in' => 0, 'out' => 0];
            $opening = $carry + $data['sa'];
            $closing = $opening + $data['in'] - $data['out'];
            $result[] = $snapshot + [
                'year' => (int) $month->year,
                'month' => (int) $month->month,
                'opening_amount' => self::money($opening),
                'incoming_amount' => self::money($data['in']),
                'outgoing_amount' => self::money($data['out']),
                'closing_amount' => self::money($closing),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $carry = $closing;
        }
        return $result;
    }

    private static function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private static function money(int $cents): string
    {
        $absolute = abs($cents);
        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
