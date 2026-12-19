<?php

namespace App\Services\Dashboard;

use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Schema;
use App\Models\Income;
use App\Models\Expense;
use App\Models\Receivable;
use App\Models\Payable;
use App\Models\CashReceipt;        // pembayaran piutang
use App\Models\Payment;            // pembayaran hutang
use App\Models\BalanceAdjustment;
use App\Models\FundTransfer;

class DashboardCashflowService
{
    /**
     * Build REAL CASHFLOW (event-based)
     */
    public static function build($start, $end, $mode, $owner = 'all'): array
    {
        // ======================================================
        // BASE QUERY
        // ======================================================
        $incQ = Income::query();
        $expQ = Expense::query();
        $rcvQ = Receivable::query();
        $payQ = Schema::hasTable('payables') ? Payable::query() : null;
        $rcpQ = Schema::hasTable('cash_receipts') ? CashReceipt::query() : null;
        $pmtQ = Schema::hasTable('payments') ? Payment::query() : null;
        $adjQ = Schema::hasTable('balances_adjustments') ? BalanceAdjustment::query() : null;
        $trfQ = Schema::hasTable('fund_transfers') ? FundTransfer::query() : null;

        if ($owner !== 'all') {
            $incQ->where('user_id', $owner);
            $expQ->where('user_id', $owner);
            $rcvQ->where('user_id', $owner);
            if ($payQ) $payQ->where('user_id', $owner);
            if ($rcpQ) $rcpQ->where('user_id', $owner);
            if ($pmtQ) $pmtQ->where('user_id', $owner);
            if ($adjQ) $adjQ->where('user_id', $owner);
            if ($trfQ) $trfQ->where('user_id', $owner);
        }

        // ======================================================
        // HELPER AGGREGATOR
        // ======================================================
        $aggregate = function ($query, $dateCol, $amountCol, $sign) use ($start, $end, $mode) {

            $result = [];

            if ($mode === 'year') {
                $rows = (clone $query)
                    ->selectRaw("MONTH($dateCol) m, SUM($amountCol) total")
                    ->whereBetween($dateCol, [$start, $end])
                    ->groupBy('m')
                    ->pluck('total', 'm');

                for ($m = 1; $m <= 12; $m++) {
                    $val = $rows[$m] ?? 0;
                    $result[$m] = $sign === '-' ? -1 * $val : $val;
                }
            } else {
                $rows = (clone $query)
                    ->selectRaw("DATE($dateCol) d, SUM($amountCol) total")
                    ->whereBetween($dateCol, [$start, $end])
                    ->groupBy('d')
                    ->pluck('total', 'd');

                foreach (CarbonPeriod::create($start, $end) as $d) {
                    $key = $d->toDateString();
                    $val = $rows[$key] ?? 0;
                    $result[$key] = $sign === '-' ? -1 * $val : $val;
                }
            }

            return $result;
        };

        // ======================================================
        // CASHFLOW COMPONENTS
        // ======================================================
        $flows = [];

        // + Income
        $flows['income'] = $aggregate($incQ, 'transaction_date', 'amount', '+');

        // - Expense
        $flows['expense'] = $aggregate($expQ, 'transaction_date', 'amount', '-');

        // - Piutang (uang keluar)
        $flows['receivable'] = $aggregate($rcvQ, 'transaction_date', 'loan_amount', '-');

        // + Payment Piutang
        if ($rcpQ) {
            $flows['receivable_payment'] = $aggregate($rcpQ, 'paid_at', 'amount', '+');
        }

        // + Hutang baru
        if ($payQ) {
            $flows['payable'] = $aggregate($payQ, 'transaction_date', 'loan_amount', '+');
        }

        // - Payment Hutang
        if ($pmtQ) {
            $flows['payable_payment'] = $aggregate($pmtQ, 'paid_at', 'amount', '-');
        }

        // ± Adjustment saldo
        if ($adjQ) {
            $flows['adjustment'] = [];
            $rows = (clone $adjQ)
                ->selectRaw("
                        DATE(adjustment_date) d,
                        SUM(
                            CASE
                                WHEN direction = 'plus' THEN amount
                                ELSE amount * -1
                            END
                        ) total
                    ")
                ->whereBetween('adjustment_date', [$start, $end])
                ->groupBy('d')
                ->pluck('total', 'd');

            foreach (CarbonPeriod::create($start, $end) as $d) {
                $flows['adjustment'][$d->toDateString()] =
                    $rows[$d->toDateString()] ?? 0;
            }
        }
        // ======================================================
        // FUND TRANSFER (NET ZERO)
        // ======================================================
        // FUND TRANSFER (NET ZERO)
        if ($trfQ) {
            // Transfer OUT (−)
            $flows['transfer_out'] = $aggregate(
                $trfQ,
                'transaction_date',
                'amount',
                '-'
            );

            // Transfer IN (+)
            $flows['transfer_in'] = $aggregate(
                $trfQ,
                'transaction_date',
                'amount',
                '+'
            );
        }


        // ======================================================
        // BUILD FINAL NET CASHFLOW
        // ======================================================
        $labels = [];
        $net    = [];

        if ($mode === 'year') {
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = now()->setMonth($m)->isoFormat('MMM');
                $sum = 0;
                foreach ($flows as $flow) {
                    $sum += $flow[$m] ?? 0;
                }
                $net[] = $sum;
            }
        } else {
            foreach (CarbonPeriod::create($start, $end) as $d) {
                $key = $d->toDateString();
                $labels[] = $d->isoFormat('D');
                $sum = 0;
                foreach ($flows as $flow) {
                    $sum += $flow[$key] ?? 0;
                }
                $net[] = $sum;
            }
        }

        return [
            'labels' => $labels,
            'net'    => $net,
            'detail' => $flows, // untuk drill-down / stacked chart
        ];
    }
}
