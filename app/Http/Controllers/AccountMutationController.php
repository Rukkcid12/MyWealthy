<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use App\Support\BankLedger;

class AccountMutationController extends Controller
{
    /* ============================================================
     *  UTILITIES
     * ============================================================ */

    /** Ambil kolom tanggal pertama yang tersedia dari daftar kandidat. */
    private function col(string $table, array $candidates): ?string
    {
        foreach ($candidates as $c) {
            if (Schema::hasColumn($table, $c)) {
                return $c;
            }
        }
        return null;
    }

    /** Tambahkan filter user_id & soft delete secara opsional. */
    private function applyFilters($q, string $table, bool $filterUser = true, bool $filterSoftDelete = true)
    {
        if ($filterUser && Schema::hasColumn($table, 'user_id')) {
            $q->where("$table.user_id", Auth::id());
        }

        if ($filterSoftDelete && Schema::hasColumn($table, 'deleted_at')) {
            $q->whereNull("$table.deleted_at");
        }

        return $q;
    }

    /** Daftar akun dari opening_balances. */
    private function listAccounts()
    {
        return DB::table('opening_balances')
            ->select([
                'id',
                'name',
                'category',
                'bank_id',
                DB::raw("TRIM(COALESCE(name, '')) AS label"),
            ])
            ->where('user_id', Auth::id())
            ->orderBy('name')
            ->get();
    }

    /* ============================================================
     *  SALDO AWAL (<= H-1) — mengikuti rumus current_amount
     * ============================================================ */

    private function computeOpeningBalance(int $accountId, string $dayBefore): float
    {
        if (BankLedger::available()) {
            return round((float) DB::table('bank_tran')->where('opening_balance_id', $accountId)
                ->whereDate('transaction_date', '<=', $dayBefore)->sum('nominal'), 2);
        }

        $opening = 0.0;

        // 1) Opening balance
        $tbl = 'opening_balances';
        $d   = $this->col($tbl, ['effective_date', 'created_at']);

        $q = DB::table($tbl)->where('id', $accountId);
        $this->applyFilters($q, $tbl, true, true);
        if ($d) {
            $q->whereDate($d, '<=', $dayBefore);
        }

        $opening += (float) $q->sum('opening_amount');

        // 2) Balance adjustments
        if (Schema::hasTable('balances_adjustments')) {
            $tbl = 'balances_adjustments';
            $d   = $this->col($tbl, ['adjustment_date', 'created_at']);

            $base = DB::table($tbl)->where('opening_balance_id', $accountId);
            // jangan filter user_id, cukup berdasarkan OB
            $this->applyFilters($base, $tbl, false, true);
            if ($d) {
                $base->whereDate($d, '<=', $dayBefore);
            }

            $plus  = (float) (clone $base)->where('direction', 'plus')->sum('amount');
            $minus = (float) (clone $base)->where('direction', 'minus')->sum('amount');

            $opening += $plus - $minus;
        }

        // 3) Incomes
        if (Schema::hasTable('incomes')) {
            $tbl = 'incomes';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening += (float) $q->sum('amount');
        }

        // 4) Expenses
        if (Schema::hasTable('expenses')) {
            $tbl = 'expenses';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening -= (float) $q->sum('amount');
        }

        // 5) Transfer In / Out
        if (Schema::hasTable('fund_transfers')) {
            $tbl = 'fund_transfers';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            // IN
            $qin = DB::table($tbl)
                ->where('to_opening_balance_id', $accountId);
            $this->applyFilters($qin, $tbl, false, true);
            if ($d) {
                $qin->whereDate($d, '<=', $dayBefore);
            }
            $qin->join('opening_balances as ob_to', 'ob_to.id', '=', "$tbl.to_opening_balance_id")
                ->where('ob_to.user_id', Auth::id());

            $opening += (float) $qin->sum('amount');

            // OUT
            $qout = DB::table($tbl)
                ->where('from_opening_balance_id', $accountId);
            $this->applyFilters($qout, $tbl, false, true);
            if ($d) {
                $qout->whereDate($d, '<=', $dayBefore);
            }
            $qout->join('opening_balances as ob_fr', 'ob_fr.id', '=', "$tbl.from_opening_balance_id")
                ->where('ob_fr.user_id', Auth::id());

            $opening -= (float) $qout->sum('amount');
        }

        // 6) Receivables (loan_amount keluar)
        if (Schema::hasTable('receivables')) {
            $tbl = 'receivables';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening -= (float) $q->sum('loan_amount');
        }

        // 7) Cash receipts (bayar piutang masuk)
        if (Schema::hasTable('cash_receipts')) {
            $tbl = 'cash_receipts';
            $d   = $this->col($tbl, ['paid_at', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening += (float) $q->sum('amount');
        }

        // 8) Payables (hutang dibuat, uang MASUK) – pakai loan_amount
        if (Schema::hasTable('payables')) {
            $tbl = 'payables';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening += (float) $q->sum('loan_amount');
        }

        // 9) Payments (bayar hutang, uang KELUAR)
        if (Schema::hasTable('payments')) {
            $tbl = 'payments';
            $d   = $this->col($tbl, ['paid_at', 'created_at']);

            $q = DB::table($tbl)->where('opening_balance_id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            if ($d) {
                $q->whereDate($d, '<=', $dayBefore);
            }

            $opening -= (float) $q->sum('amount');
        }

        return $opening;
    }

    /* ============================================================
     *  MUTASI DALAM RANGE
     * ============================================================ */

    private function fetchRangeMutations(int $accountId, string $startDate, string $endDate)
    {
        if (BankLedger::available()) {
            $labels = [
                'SA' => 'Saldo Awal', 'PT' => 'Penyesuaian Tambah', 'PK' => 'Penyesuaian Kurang',
                'TM' => 'Transaksi Masuk', 'TK' => 'Transaksi Keluar',
                'PD' => 'Pindah Dana', 'TF' => 'Transfer Beda Pemilik',
                'HM' => 'Hutang Masuk', 'PG' => 'Piutang Keluar',
                'HK' => 'Pembayaran Hutang', 'PM' => 'Pembayaran Piutang',
            ];
            return DB::table('bank_tran')->where('opening_balance_id', $accountId)
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->orderBy('transaction_date')->orderBy('id')->get()
                ->map(function ($row) use ($labels) {
                    $nominal = (float) $row->nominal;
                    return [
                        'date' => $row->transaction_date,
                        'type' => $labels[$row->transaction_type] ?? $row->transaction_type,
                        'ref' => strtoupper($row->source_table).'#'.$row->source_id.($row->leg === 'main' ? '' : '-'.$row->leg),
                        'desc' => $row->description ?: '-',
                        'debit' => max(0, $nominal),
                        'credit' => max(0, -$nominal),
                    ];
                });
        }

        $rows = collect();

        // Opening Balance sebagai mutasi jika tanggalnya di range
        $tbl = 'opening_balances';
        $d   = $this->col($tbl, ['effective_date', 'created_at']);
        if ($d) {
            $q = DB::table($tbl)->where('id', $accountId);
            $this->applyFilters($q, $tbl, true, true);
            $q->whereDate($d, '>=', $startDate)->whereDate($d, '<=', $endDate);

            $rows = $rows->merge(
                $q->get()->map(function ($r) use ($d) {
                    return [
                        'date'   => (string) $r->{$d},
                        'type'   => 'Opening Balance',
                        'ref'    => 'OB#' . $r->id,
                        'desc'   => $r->notes ?? '-',
                        'debit'  => (float) $r->opening_amount,
                        'credit' => 0.0,
                    ];
                })
            );
        }

        // Adjustments
        if (Schema::hasTable('balances_adjustments')) {
            $tbl = 'balances_adjustments';
            $d   = $this->col($tbl, ['adjustment_date', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, false, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        $plus = ($r->direction === 'plus');
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => $plus ? 'Adjustment (+)' : 'Adjustment (-)',
                            'ref'    => 'ADJ#' . $r->id,
                            'desc'   => $r->reason ?? '-',
                            'debit'  => $plus ? (float) $r->amount : 0.0,
                            'credit' => $plus ? 0.0 : (float) $r->amount,
                        ];
                    })
                );
            }
        }

        // Incomes
        if (Schema::hasTable('incomes')) {
            $tbl = 'incomes';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Income',
                            'ref'    => 'INC#' . $r->id,
                            'desc'   => $r->description ?? '-',
                            'debit'  => (float) $r->amount,
                            'credit' => 0.0,
                        ];
                    })
                );
            }
        }

        // Expenses
        if (Schema::hasTable('expenses')) {
            $tbl = 'expenses';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Expense',
                            'ref'    => 'EXP#' . $r->id,
                            'desc'   => $r->description ?? '-',
                            'debit'  => 0.0,
                            'credit' => (float) $r->amount,
                        ];
                    })
                );
            }
        }

        // Fund transfers
        if (Schema::hasTable('fund_transfers')) {
            $tbl = 'fund_transfers';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            if ($d) {
                // IN
                $qin = DB::table($tbl)
                    ->where('to_opening_balance_id', $accountId);
                $this->applyFilters($qin, $tbl, false, true);
                $qin->whereDate($d, '>=', $startDate)->whereDate($d, '<=', $endDate);
                $qin->join('opening_balances as ob_to', 'ob_to.id', '=', "$tbl.to_opening_balance_id")
                    ->where('ob_to.user_id', Auth::id());

                $rows = $rows->merge(
                    $qin->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Transfer In',
                            'ref'    => 'TRF#' . $r->id,
                            'desc'   => $r->description ?? '-',
                            'debit'  => (float) $r->amount,
                            'credit' => 0.0,
                        ];
                    })
                );

                // OUT
                $qout = DB::table($tbl)
                    ->where('from_opening_balance_id', $accountId);
                $this->applyFilters($qout, $tbl, false, true);
                $qout->whereDate($d, '>=', $startDate)->whereDate($d, '<=', $endDate);
                $qout->join('opening_balances as ob_fr', 'ob_fr.id', '=', "$tbl.from_opening_balance_id")
                    ->where('ob_fr.user_id', Auth::id());

                $rows = $rows->merge(
                    $qout->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Transfer Out',
                            'ref'    => 'TRF#' . $r->id,
                            'desc'   => $r->description ?? '-',
                            'debit'  => 0.0,
                            'credit' => (float) $r->amount,
                        ];
                    })
                );
            }
        }

        // Receivables (Given)
        if (Schema::hasTable('receivables')) {
            $tbl = 'receivables';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Receivable Given',
                            'ref'    => 'RCV#' . $r->id,
                            'desc'   => $r->comment ?? '-',
                            'debit'  => 0.0,
                            'credit' => (float) $r->loan_amount,
                        ];
                    })
                );
            }
        }

        // Cash receipts (Receivable Payment)
        if (Schema::hasTable('cash_receipts')) {
            $tbl = 'cash_receipts';
            $d   = $this->col($tbl, ['paid_at', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Receivable Payment',
                            'ref'    => 'CR#' . $r->id,
                            'desc'   => $r->note ?? '-',
                            'debit'  => (float) $r->amount,
                            'credit' => 0.0,
                        ];
                    })
                );
            }
        }

        // Payables (Created) — pakai loan_amount
        if (Schema::hasTable('payables')) {
            $tbl = 'payables';
            $d   = $this->col($tbl, ['transaction_date', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Payable Created',
                            'ref'    => 'PBL#' . $r->id,
                            'desc'   => $r->comment ?? '-',
                            'debit'  => (float) $r->loan_amount,
                            'credit' => 0.0,
                        ];
                    })
                );
            }
        }

        // Payments (Payable Payment)
        if (Schema::hasTable('payments')) {
            $tbl = 'payments';
            $d   = $this->col($tbl, ['paid_at', 'created_at']);

            if ($d) {
                $q = DB::table($tbl)
                    ->where('opening_balance_id', $accountId)
                    ->whereDate($d, '>=', $startDate)
                    ->whereDate($d, '<=', $endDate);

                $this->applyFilters($q, $tbl, true, true);

                $rows = $rows->merge(
                    $q->get()->map(function ($r) use ($d) {
                        return [
                            'date'   => (string) $r->{$d},
                            'type'   => 'Payable Payment',
                            'ref'    => 'PMT#' . $r->id,
                            'desc'   => $r->note ?? '-',
                            'debit'  => 0.0,
                            'credit' => (float) $r->amount,
                        ];
                    })
                );
            }
        }

        return $rows;
    }

    /* ============================================================
     *  BUILD DATA
     * ============================================================ */

    private function buildReportData(Request $request, bool $paginate = true): array
    {
        $pageSize = (int) $request->query('page_size', 25);
        if (!in_array($pageSize, [10, 25, 50])) {
            $pageSize = 25;
        }

        $accounts  = $this->listAccounts();
        $accountId = (int) ($request->query('account_id') ?: optional($accounts->first())->id);
        if ($accountId && ! $accounts->contains('id', $accountId)) abort(403);

        $today     = now()->timezone(config('app.timezone', 'Asia/Jakarta'));
        $startDate = $request->query('start_date', $today->copy()->startOfMonth()->toDateString());
        $endDate   = $request->query('end_date',   $today->copy()->endOfMonth()->toDateString());

        if (!$accountId) {
            return [
                'accounts'  => $accounts,
                'rows'      => collect(),
                'paginator' => new LengthAwarePaginator([], 0, $pageSize),
                'summary'   => [
                    'opening' => 0,
                    'debit'   => 0,
                    'credit'  => 0,
                    'closing' => 0,
                    'account' => '—',
                ],
                'pageSize'  => $pageSize,
                'accountId' => null,
                'startDate' => $startDate,
                'endDate'   => $endDate,
            ];
        }

        $dayBefore = Carbon::parse($startDate)->subDay()->toDateString();

        // saldo awal
        $opening = $this->computeOpeningBalance($accountId, $dayBefore);

        // mutasi range
        $rows = $this->fetchRangeMutations($accountId, $startDate, $endDate);

        // sort
        $rows = $rows->sortBy([
            ['date', 'asc'],
            ['ref',  'asc'],
        ])->values();

        // sisip saldo awal
        $rows->prepend([
            'date'   => $startDate,
            'type'   => 'Saldo Awal',
            'ref'    => '—',
            'desc'   => 'Saldo awal per ' . Carbon::parse($startDate)->format('d M Y'),
            'debit'  => 0.0,
            'credit' => 0.0,
        ]);

        // running + summary
        $running     = $opening;
        $totalDebit  = 0.0;
        $totalCredit = 0.0;

        $computed = $rows->map(function ($r) use (&$running, &$totalDebit, &$totalCredit) {
            $running    += ((float) $r['debit'] - (float) $r['credit']);
            $totalDebit += (float) $r['debit'];
            $totalCredit += (float) $r['credit'];

            $r['running'] = $running;
            return $r;
        });

        // pagination kalau diminta
        if ($paginate) {
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $slice = $computed->slice(($currentPage - 1) * $pageSize, $pageSize)->values();

            $paginator   = new LengthAwarePaginator(
                $slice,
                $computed->count(),
                $pageSize,
                $currentPage,
                ['path' => request()->url(), 'query' => request()->query()]
            );
            $rowsForView = $slice;
        } else {
            $paginator   = null;
            $rowsForView = $computed->values();
        }

        $acc   = $accounts->firstWhere('id', $accountId);
        $label = $acc->label ?? ($acc->name ?? '—');

        return [
            'accounts'  => $accounts,
            'rows'      => $rowsForView,
            'paginator' => $paginator,
            'summary'   => [
                'opening' => $opening,
                'debit'   => $totalDebit,
                'credit'  => $totalCredit,
                'closing' => $running,
                'account' => $label,
            ],
            'pageSize'  => $pageSize,
            'accountId' => $accountId,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ];
    }

    /* ============================================================
     *  INDEX
     * ============================================================ */

    public function index(Request $request)
    {
        $data = $this->buildReportData($request, true);
        return view('reports.account-mutation', $data);
    }

    /* ============================================================
     *  EXPORT CSV
     * ============================================================ */

    public function export(Request $request)
    {
        $data = $this->buildReportData($request, false);

        $rows    = collect($data['rows'] ?? []);
        $summary = (array) ($data['summary'] ?? []);

        $filename = 'account-mutation-' . now()->format('Ymd_His') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($rows, $summary) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Tanggal', 'Tipe', 'Ref', 'Deskripsi', 'Debit', 'Credit', 'Running']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['date']   ?? '',
                    $r['type']   ?? '',
                    $r['ref']    ?? '',
                    $r['desc']   ?? '',
                    number_format((float) ($r['debit']   ?? 0), 2, ',', '.'),
                    number_format((float) ($r['credit']  ?? 0), 2, ',', '.'),
                    number_format((float) ($r['running'] ?? 0), 2, ',', '.'),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['', '', '', 'Saldo Awal',   number_format((float) ($summary['opening'] ?? 0), 2, ',', '.'), '', '']);
            fputcsv($out, ['', '', '', 'Total Debit',  number_format((float) ($summary['debit']   ?? 0), 2, ',', '.'), '', '']);
            fputcsv($out, ['', '', '', 'Total Credit', number_format((float) ($summary['credit']  ?? 0), 2, ',', '.'), '', '']);
            fputcsv($out, ['', '', '', 'Saldo Akhir',  number_format((float) ($summary['closing'] ?? 0), 2, ',', '.'), '', '']);

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
