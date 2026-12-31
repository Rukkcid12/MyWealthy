<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BankLedger;
use App\Support\FinancialVisibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountMutationController extends Controller
{
    private const TYPE_LABELS = [
        'SA' => 'Saldo Awal', 'PT' => 'Penyesuaian Tambah', 'PK' => 'Penyesuaian Kurang',
        'TM' => 'Transaksi Masuk', 'TK' => 'Transaksi Keluar',
        'PD' => 'Pindah Dana', 'TF' => 'Transfer Beda Pemilik',
        'HM' => 'Hutang Masuk', 'PG' => 'Piutang Keluar',
        'HK' => 'Pembayaran Hutang', 'PM' => 'Pembayaran Piutang',
    ];

    public function index(Request $request)
    {
        return view('reports.account-mutation', $this->reportData($request, true));
    }

    public function export(Request $request)
    {
        $data = $this->reportData($request, false);
        $filename = 'mutasi-bank-'.now('Asia/Jakarta')->format('Ymd_His').'.csv';

        return response()->stream(function () use ($data) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Tanggal', 'Tanggal entry', 'Akun', 'Jenis', 'Referensi', 'Keterangan', 'Masuk', 'Keluar', 'Saldo']);
            fputcsv($output, [$data['startDate'], '', '', 'Saldo awal periode', '', '', '', '', $this->csvAmount($data['summary']['opening'])]);

            foreach ($data['rows'] as $row) {
                fputcsv($output, [
                    $row['date'], $row['entry_at'], $row['account'], $row['type'], $row['ref'], $row['desc'],
                    $this->csvAmount($row['debit']), $this->csvAmount($row['credit']), $this->csvAmount($row['running']),
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, ['', '', '', '', '', 'Total masuk', $this->csvAmount($data['summary']['debit']), '', '']);
            fputcsv($output, ['', '', '', '', '', 'Total keluar', '', $this->csvAmount($data['summary']['credit']), '']);
            fputcsv($output, ['', '', '', '', '', 'Saldo akhir', '', '', $this->csvAmount($data['summary']['closing'])]);
            fclose($output);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function reportData(Request $request, bool $paginate): array
    {
        if (! BankLedger::available()) {
            abort(503, 'Jalankan migrasi bank_tran dan bank_balance terlebih dahulu.');
        }

        $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'account_id' => ['nullable', 'integer'],
        ]);

        $today = CarbonImmutable::now('Asia/Jakarta');
        $startDate = $request->query('start_date') ?: $today->startOfMonth()->toDateString();
        $endDate = $request->query('end_date') ?: $today->endOfMonth()->toDateString();
        if ($startDate > $endDate) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal akhir harus sama atau setelah tanggal mulai.']);
        }

        $visibility = FinancialVisibility::fromRequest($request, 'reports.account-mutation', 'owner');
        $ownerId = $visibility->ownerId;
        $accounts = DB::table('opening_balances as account')
            ->leftJoin('cashbank as bank', 'bank.id', '=', 'account.bank_id')
            ->leftJoin('users as owner', 'owner.id', '=', 'account.user_id')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('account.user_id', $ownerId))
            ->select('account.id', 'account.name', 'account.user_id', 'bank.bank_name', 'bank.bank_id as account_number', 'owner.name as owner_name')
            ->orderBy('owner.name')->orderBy('account.name')->get();

        $requestedAccount = $request->query('account_id');
        $accountId = $requestedAccount ? (int) $requestedAccount : null;
        $account = $accountId === null ? null : $accounts->firstWhere('id', $accountId);
        if ($accountId !== null && ! $account) abort(403);
        $accountIds = $accountId === null ? $accounts->pluck('id')->all() : [$accountId];

        $requestedSize = $request->query('per_page', $request->query('page_size', 50));
        $pageSize = is_scalar($requestedSize) && in_array((int) $requestedSize, [10, 25, 50], true)
            ? (int) $requestedSize : 50;

        $opening = (float) DB::table('bank_tran')->whereIn('opening_balance_id', $accountIds)
            ->where('transaction_date', '<', $startDate)->sum('nominal');
        $period = DB::table('bank_tran')->whereIn('opening_balance_id', $accountIds)
            ->whereBetween('transaction_date', [$startDate, $endDate]);
        $movement = (clone $period)->selectRaw(
            'COALESCE(SUM(CASE WHEN nominal > 0 THEN nominal ELSE 0 END), 0) AS incoming, '.
            'COALESCE(SUM(CASE WHEN nominal < 0 THEN -nominal ELSE 0 END), 0) AS outgoing'
        )->first();
        $incoming = round((float) ($movement->incoming ?? 0), 2);
        $outgoing = round((float) ($movement->outgoing ?? 0), 2);

        $query = (clone $period)->leftJoin('opening_balances as account', 'account.id', '=', 'bank_tran.opening_balance_id')
            ->select([
                'bank_tran.id', 'bank_tran.transaction_date', 'bank_tran.entry_at', 'bank_tran.transaction_type', 'bank_tran.source_table',
                'bank_tran.source_id', 'bank_tran.leg', 'bank_tran.description', 'bank_tran.nominal',
                'account.name as account_name', 'bank_tran.bank_name', 'bank_tran.account_number', 'bank_tran.owner_name',
            ])->selectRaw('SUM(bank_tran.nominal) OVER (ORDER BY bank_tran.transaction_date, bank_tran.id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) AS period_running')
                ->orderBy('bank_tran.transaction_date')->orderBy('bank_tran.id');
        $result = $paginate ? $query->paginate($pageSize)->withQueryString() : $query->get();
        $rows = $result->map(fn (object $row) => $this->formatRow($row, $opening));
        if ($paginate) $result->setCollection($rows);

        return [
            'accounts' => $accounts,
            'owners' => $visibility->canViewAll ? User::orderBy('name')->get(['id', 'name']) : collect(),
            'canViewAll' => $visibility->canViewAll,
            'ownerId' => $ownerId,
            'accountId' => $accountId ?: null,
            'account' => $account,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'pageSize' => $pageSize,
            'rows' => $paginate ? $result : $rows,
            'summary' => [
                'opening' => $opening,
                'debit' => $incoming,
                'credit' => $outgoing,
                'closing' => round($opening + $incoming - $outgoing, 2),
                'account' => $account?->name ?? ($accounts->isEmpty() ? 'Belum ada akun' : 'Semua akun'),
            ],
        ];
    }

    private function formatRow(object $row, float $opening): array
    {
        $nominal = (float) $row->nominal;

        return [
            'date' => $row->transaction_date,
            'entry_at' => $row->entry_at,
            'account' => ($row->account_name ?: 'Akun tidak tersedia').' · '.($row->bank_name ?: 'Bank tidak tersedia').($row->account_number ? ' · '.$row->account_number : '').($row->owner_name ? ' · '.$row->owner_name : ''),
            'code' => $row->transaction_type,
            'type' => self::TYPE_LABELS[$row->transaction_type] ?? $row->transaction_type,
            'ref' => strtoupper($row->source_table).' #'.$row->source_id.($row->leg === 'main' ? '' : ' · '.$row->leg),
            'desc' => $row->description ?: 'Tanpa keterangan',
            'debit' => max(0, $nominal),
            'credit' => max(0, -$nominal),
            'running' => round($opening + (float) $row->period_running, 2),
        ];
    }

    private function csvAmount(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
