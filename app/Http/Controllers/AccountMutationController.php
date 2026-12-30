<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BankLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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
            fputcsv($output, ['Tanggal', 'Tanggal entry', 'Jenis', 'Referensi', 'Keterangan', 'Masuk', 'Keluar', 'Saldo']);
            fputcsv($output, [$data['startDate'], '', 'Saldo awal periode', '', '', '', '', $this->csvAmount($data['summary']['opening'])]);

            foreach ($data['rows'] as $row) {
                fputcsv($output, [
                    $row['date'], $row['entry_at'], $row['type'], $row['ref'], $row['desc'],
                    $this->csvAmount($row['debit']), $this->csvAmount($row['credit']), $this->csvAmount($row['running']),
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, ['', '', '', '', 'Total masuk', $this->csvAmount($data['summary']['debit']), '', '']);
            fputcsv($output, ['', '', '', '', 'Total keluar', '', $this->csvAmount($data['summary']['credit']), '']);
            fputcsv($output, ['', '', '', '', 'Saldo akhir', '', '', $this->csvAmount($data['summary']['closing'])]);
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
            'owner' => ['nullable', 'integer'],
        ]);

        $today = CarbonImmutable::now('Asia/Jakarta');
        $startDate = $request->query('start_date') ?: $today->startOfMonth()->toDateString();
        $endDate = $request->query('end_date') ?: $today->endOfMonth()->toDateString();
        if ($startDate > $endDate) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal akhir harus sama atau setelah tanggal mulai.']);
        }

        $ownerId = $request->query('owner') ? (int) $request->query('owner') : null;
        $accounts = DB::table('opening_balances as account')
            ->leftJoin('cashbank as bank', 'bank.id', '=', 'account.bank_id')
            ->leftJoin('users as owner', 'owner.id', '=', 'account.user_id')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('account.user_id', $ownerId))
            ->select('account.id', 'account.name', 'account.user_id', 'bank.bank_name', 'bank.bank_id as account_number', 'owner.name as owner_name')
            ->orderBy('owner.name')->orderBy('account.name')->get();

        $requestedAccount = $request->query('account_id');
        $accountId = $requestedAccount ? (int) $requestedAccount : (int) ($accounts->first()->id ?? 0);
        $account = $accounts->firstWhere('id', $accountId);
        if ($requestedAccount && ! $account) abort(403);

        $requestedSize = $request->query('per_page', $request->query('page_size', 50));
        $pageSize = is_scalar($requestedSize) && in_array((int) $requestedSize, [10, 25, 50], true)
            ? (int) $requestedSize : 50;

        $opening = $accountId ? (float) DB::table('bank_tran')->where('opening_balance_id', $accountId)
            ->where('transaction_date', '<', $startDate)->sum('nominal') : 0.0;
        $period = $accountId ? DB::table('bank_tran')->where('opening_balance_id', $accountId)
            ->whereBetween('transaction_date', [$startDate, $endDate]) : null;
        $movement = $period ? (clone $period)->selectRaw(
            'COALESCE(SUM(CASE WHEN nominal > 0 THEN nominal ELSE 0 END), 0) AS incoming, '.
            'COALESCE(SUM(CASE WHEN nominal < 0 THEN -nominal ELSE 0 END), 0) AS outgoing'
        )->first() : null;
        $incoming = round((float) ($movement->incoming ?? 0), 2);
        $outgoing = round((float) ($movement->outgoing ?? 0), 2);

        if ($period) {
            $query = (clone $period)->select([
                'id', 'transaction_date', 'entry_at', 'transaction_type', 'source_table',
                'source_id', 'leg', 'description', 'nominal',
            ])->selectRaw('SUM(nominal) OVER (ORDER BY transaction_date, id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) AS period_running')
                ->orderBy('transaction_date')->orderBy('id');
            $result = $paginate ? $query->paginate($pageSize)->withQueryString() : $query->get();
            $rows = $result->map(fn (object $row) => $this->formatRow($row, $opening));
            if ($paginate) $result->setCollection($rows);
        } else {
            $rows = collect();
            $result = $paginate ? new LengthAwarePaginator([], 0, $pageSize, 1, ['path' => $request->url()]) : $rows;
        }

        return [
            'accounts' => $accounts,
            'owners' => User::orderBy('name')->get(['id', 'name']),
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
                'account' => $account?->name ?? 'Belum ada akun',
            ],
        ];
    }

    private function formatRow(object $row, float $opening): array
    {
        $nominal = (float) $row->nominal;

        return [
            'date' => $row->transaction_date,
            'entry_at' => $row->entry_at,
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
