<?php

namespace App\Http\Controllers;

use App\Models\ExpenseType;
use App\Models\IncomeType;
use App\Models\User;
use App\Support\FinancialVisibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function expenses(Request $request)
    {
        return $this->transactionReport($request, 'expense');
    }

    public function incomes(Request $request)
    {
        return $this->transactionReport($request, 'income');
    }

    private function transactionReport(Request $request, string $kind)
    {
        $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = CarbonImmutable::now('Asia/Jakarta');
        $start = $request->query('start_date') ?: $today->startOfMonth()->toDateString();
        $end = $request->query('end_date') ?: $today->endOfMonth()->toDateString();
        if ($start > $end) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal akhir harus sama atau setelah tanggal mulai.']);
        }

        $expense = $kind === 'expense';
        $table = $expense ? 'expenses' : 'incomes';
        $typeTable = $expense ? 'expense_types' : 'income_types';
        $typeColumn = $expense ? 'expense_type_id' : 'income_type_id';
        $typeParameter = $expense ? 'expense_type' : 'income_type';
        $typeId = $this->numericFilter($request->query($typeParameter));
        $visibility = FinancialVisibility::fromRequest($request, $expense ? 'reports.expenses' : 'reports.incomes', 'owner');
        $ownerId = $visibility->ownerId;
        $accountId = $this->numericFilter($request->query('account'));
        $accounts = DB::table('opening_balances as account')
            ->leftJoin('cashbank as bank', 'bank.id', '=', 'account.bank_id')
            ->leftJoin('users as owner', 'owner.id', '=', 'account.user_id')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('account.user_id', $ownerId))
            ->select('account.id', 'account.name', 'bank.bank_name', 'owner.name as owner_name')
            ->orderBy('owner.name')->orderBy('account.name')->get();
        if ($accountId !== null && ! $accounts->contains('id', (int) $accountId)) {
            abort(403);
        }
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $requestedSize = $request->query('per_page', $request->query('page_size', 50));
        $perPage = is_scalar($requestedSize) && in_array((int) $requestedSize, [10, 25, 50], true)
            ? (int) $requestedSize : 50;

        $base = DB::table("{$table} as tx")
            ->leftJoin("{$typeTable} as types", 'types.id', '=', "tx.{$typeColumn}")
            ->leftJoin('opening_balances as account', 'account.id', '=', 'tx.opening_balance_id')
            ->leftJoin('cashbank as bank', 'bank.id', '=', 'account.bank_id')
            ->leftJoin('users as owner', 'owner.id', '=', 'tx.user_id')
            ->whereNull('tx.deleted_at')
            ->whereBetween('tx.transaction_date', [$start, $end])
            ->when($typeId !== null, fn (Builder $query) => $query->where("tx.{$typeColumn}", $typeId))
            ->when($ownerId !== null, fn (Builder $query) => $query->where('tx.user_id', $ownerId))
            ->when($accountId !== null, fn (Builder $query) => $query->where('tx.opening_balance_id', $accountId));

        if ($search !== '') {
            $pattern = '%'.mb_strtolower($search).'%';
            $base->where(function (Builder $query) use ($pattern) {
                foreach (['tx.description', 'types.name', 'account.name', 'bank.bank_name', 'bank.bank_id', 'owner.name'] as $column) {
                    $query->orWhereRaw("LOWER(COALESCE({$column}, '')) LIKE ?", [$pattern]);
                }
            });
        }

        $summary = (clone $base)->selectRaw('COUNT(tx.id) AS transaction_count, COALESCE(SUM(tx.amount), 0) AS total, COALESCE(AVG(tx.amount), 0) AS average')->first();
        $top10 = (clone $base)
            ->selectRaw("tx.{$typeColumn} AS type_id, COALESCE(types.name, 'Tanpa jenis') AS label, COUNT(tx.id) AS transaction_count, SUM(tx.amount) AS total, AVG(tx.amount) AS average")
            ->groupBy("tx.{$typeColumn}", 'types.name')
            ->orderByDesc('total')->limit(10)->get();
        $history = (clone $base)
            ->select([
                'tx.id', 'tx.transaction_date', 'tx.description', 'tx.amount',
                'tx.opening_balance_id', 'types.name as type_name', 'account.name as account_name',
                'bank.bank_name', 'bank.bank_id as account_number', 'owner.name as owner_name',
            ])
            ->orderByDesc('tx.transaction_date')->orderByDesc('tx.id')
            ->paginate($perPage)->withQueryString();

        return view($expense ? 'reports.expenses' : 'reports.incomes', [
            'kind' => $kind,
            'start' => $start,
            'end' => $end,
            'typeParameter' => $typeParameter,
            'typeId' => $typeId,
            'ownerId' => $ownerId,
            'canViewAll' => $visibility->canViewAll,
            'accountId' => $accountId,
            'types' => $expense ? ExpenseType::orderBy('name')->get(['id', 'name']) : IncomeType::orderBy('name')->get(['id', 'name']),
            'owners' => $visibility->canViewAll ? User::orderBy('name')->get(['id', 'name']) : collect(),
            'accounts' => $accounts,
            'summary' => $summary,
            'top10' => $top10,
            'history' => $history,
            'perPage' => $perPage,
        ]);
    }

    private function numericFilter(mixed $value): ?string
    {
        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0 ? (string) $value : null;
    }
}
