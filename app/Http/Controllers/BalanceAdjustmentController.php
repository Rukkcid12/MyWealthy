<?php

namespace App\Http\Controllers;

use App\Models\BalanceAdjustment;
use App\Models\BankTransaction;
use App\Models\OpeningBalance;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BalanceAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $accounts = OpeningBalance::query()->with(['user:id,name', 'bank:id,bank_name,bank_id'])
            ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('name')->get(['id', 'name', 'bank_id', 'user_id', 'current_amount']);

        $history = DataGrid::paginate(
            BankTransaction::query()->whereIn('transaction_type', ['PT', 'PK'])
                ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id)),
            $request,
            ['bank_name', 'account_number', 'owner_name', 'description'],
            [
                'account' => fn ($query, $value) => ctype_digit($value) ? $query->where('opening_balance_id', $value) : null,
                'type' => fn ($query, $value) => in_array($value, ['PT', 'PK'], true) ? $query->where('transaction_type', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('transaction_date')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('transaction_date')->orderBy('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'transaction_date', 'type' => 'date'],
                'bank' => ['field' => 'bank_name', 'type' => 'text'],
                'number' => ['field' => 'account_number', 'type' => 'text'],
                'owner' => ['field' => 'owner_name', 'type' => 'text'],
                'type' => ['field' => 'transaction_type', 'type' => 'text'],
                'amount' => ['field' => 'nominal', 'type' => 'number'],
                'description' => ['field' => 'description', 'type' => 'text'],
            ],
        );

        return view('saldo.penyesuaian.index', compact('accounts', 'history'));
    }

    public function store(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $accountRule = Rule::exists('opening_balances', 'id');
        if (! $admin) $accountRule->where('user_id', (string) $request->user()->id);

        $data = $request->validate([
            'opening_balance_id' => ['required', $accountRule],
            'adjustment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:255'],
            'direction' => ['required', Rule::in(['plus', 'minus'])],
        ]);

        DB::transaction(function () use ($data, $request) {
            $account = OpeningBalance::whereKey($data['opening_balance_id'])->lockForUpdate()->firstOrFail();
            BalanceAdjustment::create([
                'opening_balance_id' => $account->id,
                'user_id' => $request->user()->id,
                'bank_id' => $account->bank_id,
                'adjustment_date' => $data['adjustment_date'],
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'direction' => $data['direction'],
            ]);
        });

        return redirect()->route('saldo.penyesuaian.index', ['tab' => 'history'])
            ->with('status', 'Penyesuaian tercatat sebagai PT/PK dan saldo bulanan diperbarui.');
    }

    /** Legacy JSON endpoint for existing clients. */
    public function historyAll(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $size = (int) $request->query('per_page', 50);
        $perPage = in_array($size, [10, 25, 50], true) ? $size : 50;

        $query = BalanceAdjustment::query()->with('openingBalance.user')
            ->when(! $admin, fn ($query) => $query->whereHas('openingBalance',
                fn ($account) => $account->where('user_id', $request->user()->id)))
            ->whereNull('deleted_at')
            ->when($search !== '', fn ($query) => $query->where(function ($group) use ($search) {
                $group->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('openingBalance', fn ($account) => $account->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('adjustment_date')->orderByDesc('id');

        return response()->json($query->paginate($perPage));
    }
}
