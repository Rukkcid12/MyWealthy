<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

class CurrentAmount
{
    /**
     * Tambahkan filter soft-delete hanya jika tabel punya kolom deleted_at.
     */
    protected static function withSoftDelete(string $table, Builder $q): Builder
    {
        if (Schema::hasColumn($table, 'deleted_at')) {
            // PERBAIKAN: tambahkan titik di antara nama tabel dan kolom
            $q->whereNull($table . '.deleted_at');
        }
        return $q;
    }

    /**
     * Scope query ke satu akun (opening balance) dengan fleksibel:
     *
     * - Jika tabel punya kolom opening_balance_id -> pakai itu.
     * - Jika tabel hanya punya bank_id -> pakai bank_id.
     * - Jika tabel punya dua-duanya -> prioritas opening_balance_id,
     *   lalu fallback ke bank_id kalau opening_balance_id NULL (data lama).
     */
    protected static function scopeAccount(
        string $table,
        Builder $q,
        int $openingBalanceId,
        ?int $bankId
    ): Builder {
        $hasObId   = Schema::hasColumn($table, 'opening_balance_id');
        $hasBankId = Schema::hasColumn($table, 'bank_id');

        if ($hasObId && $hasBankId && $bankId !== null) {
            // Data baru (opening_balance_id terisi) + data lama (hanya bank_id)
            $q->where(function (Builder $qq) use ($table, $openingBalanceId, $bankId) {
                $qq->where($table . '.opening_balance_id', $openingBalanceId)
                    ->orWhere(function (Builder $qq2) use ($table, $bankId) {
                        $qq2->whereNull($table . '.opening_balance_id')
                            ->where($table . '.bank_id', $bankId);
                    });
            });
        } elseif ($hasObId) {
            // Tabel hanya pakai opening_balance_id
            $q->where($table . '.opening_balance_id', $openingBalanceId);
        } elseif ($hasBankId && $bankId !== null) {
            // Tabel hanya pakai bank_id (versi lama)
            $q->where($table . '.bank_id', $bankId);
        }

        return $q;
    }

    /**
     * Hitung saldo ground-truth untuk 1 opening balance.
     */
    public static function compute(int $accountId): float
    {
        if (BankLedger::available()) {
            return round((float) DB::table('bank_tran')->where('opening_balance_id', $accountId)->sum('nominal'), 2);
        }

        // 0) Ambil opening balance + bank_id
        $ob = DB::table('opening_balances')
            ->where('id', $accountId)
            ->first(['id', 'opening_amount', 'bank_id']);

        if (!$ob) {
            return 0.0;
        }

        $opening = (float) ($ob->opening_amount ?? 0);
        $bankId  = $ob->bank_id !== null ? (int) $ob->bank_id : null;

        // 1) Penyesuaian (+/-) -> by opening_balance_id
        $adjPlus = (float) self::withSoftDelete(
            'balances_adjustments',
            DB::table('balances_adjustments')
                ->where('opening_balance_id', $accountId)
                ->where('direction', 'plus')
        )->sum('amount');

        $adjMinus = (float) self::withSoftDelete(
            'balances_adjustments',
            DB::table('balances_adjustments')
                ->where('opening_balance_id', $accountId)
                ->where('direction', 'minus')
        )->sum('amount');

        // 2) Pemasukan & Pengeluaran
        //    Deteksi otomatis: opening_balance_id ATAU bank_id
        $incomesQuery = DB::table('incomes');
        $incomesQuery = self::scopeAccount('incomes', $incomesQuery, $accountId, $bankId);
        $incomes = (float) self::withSoftDelete('incomes', $incomesQuery)->sum('amount');

        $expensesQuery = DB::table('expenses');
        $expensesQuery = self::scopeAccount('expenses', $expensesQuery, $accountId, $bankId);
        $expenses = (float) self::withSoftDelete('expenses', $expensesQuery)->sum('amount');

        // 3) Pindah Dana (fund_transfers) – perbaikan
        // 3) Pindah Dana
        $transferIn = (float) self::withSoftDelete(
            'fund_transfers',
            DB::table('fund_transfers')->where('to_opening_balance_id', $accountId)
        )->sum('amount');

        $transferOut = (float) self::withSoftDelete(
            'fund_transfers',
            DB::table('fund_transfers')->where('from_opening_balance_id', $accountId)
        )->sum('amount');

        // 4) Piutang keluar (pencairan)
        $receivableQuery = DB::table('receivables');
        $receivableQuery = self::scopeAccount('receivables', $receivableQuery, $accountId, $bankId);
        $receivableOut = (float) self::withSoftDelete('receivables', $receivableQuery)->sum('loan_amount');

        // 4b) Cash in dari pembayaran piutang.
        // opening_balance_id di cash_receipts adalah akun bank penerima pembayaran.
        $cashReceiptQuery = DB::table('cash_receipts');
        $cashReceiptQuery = self::scopeAccount('cash_receipts', $cashReceiptQuery, $accountId, $bankId);
        $cashReceiptIn = (float) self::withSoftDelete('cash_receipts', $cashReceiptQuery)
            ->sum('amount');

        // 5) Hutang (payables)
        $payableQuery = DB::table('payables');
        $payableQuery = self::scopeAccount('payables', $payableQuery, $accountId, $bankId);
        $payableIn = (float) self::withSoftDelete('payables', $payableQuery)->sum('loan_amount');

        // 5b) Cash out dari pembayaran hutang (payment)
        // 5b) Pembayaran hutang → uang KELUAR dari akun bank yang digunakan untuk membayar
        $paymentQuery = DB::table('payments')
            ->where('payments.opening_balance_id', $accountId);
        // opening_balance_id DI PAYMENT adalah akun sumber dana pembayaran

        // Soft delete payments
        $paymentOut = (float) self::withSoftDelete('payments', $paymentQuery)
            ->sum('payments.amount');

        // 6) TOTAL
        $value = $opening
            + $adjPlus - $adjMinus
            + $incomes - $expenses
            + $transferIn - $transferOut
            - $receivableOut + $cashReceiptIn
            + $payableIn - $paymentOut;

        return round($value, 2);
    }

    /**
     * Simpan hasil ke opening_balances.current_amount
     */
    public static function sync(int $accountId): void
    {
        if (BankLedger::available()) {
            BankLedger::rebuildAccount($accountId);
            return;
        }

        DB::table('opening_balances')
            ->where('id', $accountId)
            ->update([
                'current_amount' => self::compute($accountId),
                'updated_at'     => now(),
            ]);
    }

    /**
     * Versi massal
     */
    public static function syncMany(array $accountIds): void
    {
        $ids = array_unique(array_filter(array_map('intval', $accountIds)));
        sort($ids);
        if ($ids === []) return;

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $id) {
                self::sync((int) $id);
            }
        });
    }
}
