<?php

namespace App\Http\Controllers;

use App\Models\CashReceipt;
use App\Models\OpeningBalance;
use App\Models\Receivable;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashReceiptController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $cashReceipts = DataGrid::paginate(
            CashReceipt::query()->with(['receivable.party:id,name', 'openingBalance.bank:id,bank_name,bank_id'])
                ->where('user_id', $userId),
            $request,
            ['note', 'reference', 'openingBalance.name'],
            [
                'receivable' => fn ($query, $value) => ctype_digit($value) ? $query->where('receivable_id', $value) : null,
                'account' => fn ($query, $value) => ctype_digit($value) ? $query->where('opening_balance_id', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('paid_at')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('paid_at')->orderBy('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'paid_at', 'type' => 'date'],
                'account' => ['field' => 'openingBalance.name', 'type' => 'text'],
                'amount' => ['field' => 'amount', 'type' => 'number'],
                'reference' => ['field' => 'reference', 'type' => 'text'],
                'note' => ['field' => 'note', 'type' => 'text'],
            ],
        );
        $receivables = Receivable::query()->with('party:id,name')->where('user_id', $userId)->orderByDesc('id')->get();
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')->where('user_id', $userId)->orderBy('name')->get();

        return view('cash-receipts.index', compact('cashReceipts', 'receivables', 'accounts'));
    }

    public function create(Request $request)
    {
        $receivables = Receivable::query()->with('party:id,name')->where('user_id', $request->user()->id)
            ->orderByDesc('id')->get()->filter(fn (Receivable $item) => $item->remaining_amount > 0);
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $request->user()->id)->orderBy('name')->get();

        return view('cash-receipts.create', compact('receivables', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request) {
            $receivable = Receivable::query()->where('user_id', $request->user()->id)
                ->whereKey($data['receivable_id'])->lockForUpdate()->firstOrFail();
            $this->ensureRemaining($receivable, $data['amount']);
            CashReceipt::create($data + ['user_id' => $request->user()->id]);
        });

        return redirect()->route('cash-receipts.index')->with('status', 'Penerimaan piutang tercatat sebagai PM.');
    }

    public function edit(Request $request, CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($request, $cashReceipt);
        $receivables = Receivable::query()->with('party:id,name')->where('user_id', $request->user()->id)->orderByDesc('id')->get();
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $request->user()->id)->orderBy('name')->get();

        return view('cash-receipts.edit', compact('cashReceipt', 'receivables', 'accounts'));
    }

    public function update(Request $request, CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($request, $cashReceipt);
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request, $cashReceipt) {
            $current = CashReceipt::whereKey($cashReceipt->id)->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            $ids = array_unique([(int) $current->receivable_id, (int) $data['receivable_id']]);
            sort($ids);
            $receivables = Receivable::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $receivables->get((int) $data['receivable_id']);
            if (! $target || (int) $target->user_id !== (int) $request->user()->id) abort(404);
            $this->ensureRemaining($target, $data['amount'], $current->id);
            $current->update($data);
        });

        return redirect()->route('cash-receipts.index')->with('status', 'Penerimaan piutang dan jurnal PM diperbarui.');
    }

    public function destroy(Request $request, CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($request, $cashReceipt);
        DB::transaction(function () use ($request, $cashReceipt) {
            $current = CashReceipt::whereKey($cashReceipt->id)->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            Receivable::whereKey($current->receivable_id)->lockForUpdate()->first();
            $current->delete();
        });

        return redirect()->route('cash-receipts.index')->with('status', 'Penerimaan piutang dihapus dan saldo diperbarui.');
    }

    private function validated(Request $request): array
    {
        $userId = $request->user()->id;
        return $request->validate([
            'receivable_id' => ['required', Rule::exists('receivables', 'id')->where(fn ($query) =>
                $query->where('user_id', $userId)->whereNull('deleted_at'))],
            'opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')->where('user_id', (string) $userId)],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function ensureRemaining(Receivable $receivable, mixed $amount, ?int $excludeReceiptId = null): void
    {
        $paid = CashReceipt::query()->where('receivable_id', $receivable->id)
            ->when($excludeReceiptId, fn ($query) => $query->where('id', '!=', $excludeReceiptId))->sum('amount');
        $remainingCents = (int) round(((float) $receivable->loan_amount - (float) $paid) * 100);
        $amountCents = (int) round((float) $amount * 100);
        if ($amountCents > $remainingCents) {
            throw ValidationException::withMessages(['amount' => 'Jumlah penerimaan melebihi sisa piutang.']);
        }
    }

    private function authorizeOwner(Request $request, CashReceipt $cashReceipt): void
    {
        if ((int) $cashReceipt->user_id !== (int) $request->user()->id) abort(403);
    }
}
