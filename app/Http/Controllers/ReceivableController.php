<?php

namespace App\Http\Controllers;

use App\Models\Debitur;
use App\Models\OpeningBalance;
use App\Models\Receivable;
use App\Support\DataGrid;
use App\Support\DebtAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReceivableController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $receivables = DataGrid::paginate(
            Receivable::query()->with(['party:id,name', 'openingBalance.bank:id,bank_name,bank_id'])
                ->withSum('cashReceipts as settled_amount', 'amount')->where('user_id', $userId),
            $request,
            ['comment', 'party.name', 'openingBalance.name'],
            [
                'party' => fn ($query, $value) => ctype_digit($value) ? $query->where('debtor_party_id', $value) : null,
                'account' => fn ($query, $value) => ctype_digit($value) ? $query->where('opening_balance_id', $value) : null,
                'status' => fn ($query, $value) => in_array($value, ['pending', 'partial', 'paid'], true) ? $query->where('status', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('transaction_date')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('transaction_date')->orderBy('id'),
                'due' => fn ($query) => $query->orderBy('due_date')->orderBy('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'transaction_date', 'type' => 'date'],
                'party' => ['field' => 'party.name', 'type' => 'text'],
                'account' => ['field' => 'openingBalance.name', 'type' => 'text'],
                'amount' => ['field' => 'loan_amount', 'type' => 'number'],
                'due' => ['field' => 'due_date', 'type' => 'date'],
                'status' => ['field' => 'status', 'type' => 'text'],
                'comment' => ['field' => 'comment', 'type' => 'text'],
            ],
        );
        $parties = Debitur::query()->orderBy('name')->get(['id', 'name']);
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $userId)->orderBy('name')->get();
        $editing = null;
        if ($request->filled('edit')) {
            abort_unless($request->attributes->get('menuAccess')?->allows('hp.receivables.update'), 403);
            $id = $request->query('edit');
            abort_unless(is_string($id) && ctype_digit($id), 404);
            $editing = Receivable::query()->where('user_id', $userId)->findOrFail($id);
        }

        return view('hp.receivables.index', compact('receivables', 'parties', 'accounts', 'editing'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $amount = $this->amount($data);
        $userId = $request->user()->id;
        $account = OpeningBalance::query()->where('user_id', $userId)
            ->findOrFail($data['opening_balance_id']);

        DB::transaction(function () use ($data, $amount, $userId, $account) {
            Receivable::create([
                'user_id' => $userId,
                'opening_balance_id' => $account->id,
                'bank_id' => $account->bank_id,
                'debtor_party_id' => $data['debtor_party_id'],
                'transaction_date' => $data['transaction_date'],
                'loan_amount' => $amount,
                'payment_amount' => 0,
                'due_date' => $data['due_date'],
                'status' => 'pending',
                'comment' => $data['comment'] ?? '',
            ]);
        });

        return redirect()->route('hp.receivables.index', ['tab' => 'history'])->with('status', 'Piutang tercatat sebagai PG dan saldo bank diperbarui.');
    }

    public function update(Request $request, Receivable $receivable)
    {
        $this->authorizeOwner($request, $receivable);
        $data = $this->validated($request);
        $amount = $this->amount($data);
        $account = OpeningBalance::query()->where('user_id', $request->user()->id)
            ->findOrFail($data['opening_balance_id']);

        DB::transaction(function () use ($receivable, $data, $amount, $account, $request) {
            $current = Receivable::query()->where('user_id', $request->user()->id)
                ->whereKey($receivable->id)->lockForUpdate()->firstOrFail();
            if ((int) round($amount * 100) < (int) round($current->paid_amount * 100)) {
                throw ValidationException::withMessages(['formatted_amount' => 'Pokok piutang tidak boleh lebih kecil dari total penerimaan.']);
            }
            $current->update([
                'opening_balance_id' => $account->id,
                'bank_id' => $account->bank_id,
                'debtor_party_id' => $data['debtor_party_id'],
                'transaction_date' => $data['transaction_date'],
                'loan_amount' => $amount,
                'due_date' => $data['due_date'],
                'comment' => $data['comment'] ?? '',
            ]);
        });

        return redirect()->route('hp.receivables.index', ['tab' => 'history'])->with('status', 'Piutang dan jurnal PG diperbarui.');
    }

    public function destroy(Request $request, Receivable $receivable)
    {
        $this->authorizeOwner($request, $receivable);
        DB::transaction(function () use ($receivable, $request) {
            $current = Receivable::query()->where('user_id', $request->user()->id)
                ->whereKey($receivable->id)->lockForUpdate()->firstOrFail();
            if ($current->cashReceipts()->exists()) {
                throw ValidationException::withMessages(['receivable' => 'Piutang dengan penerimaan aktif tidak dapat dihapus.']);
            }
            $current->delete();
        });

        return redirect()->route('hp.receivables.index', ['tab' => 'history'])->with('status', 'Piutang dihapus dan saldo bank diperbarui.');
    }

    public function updateDueDate(Request $request, Receivable $receivable)
    {
        $this->authorizeOwner($request, $receivable);
        $data = $request->validate(['due_date' => ['required', 'date']]);
        $receivable->update($data);

        return back()->with('status', 'Jatuh tempo piutang diperbarui.');
    }

    public function pay(Request $request, Receivable $receivable)
    {
        $this->authorizeOwner($request, $receivable);
        $request->merge(['receivable_id' => $receivable->id]);

        return app(CashReceiptController::class)->store($request);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'debtor_party_id' => ['required', Rule::exists('debiturs', 'id')],
            'opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')->where('user_id', (string) $request->user()->id)],
            'transaction_date' => ['required', 'date'],
            'formatted_amount' => ['required', 'string', 'max:40'],
            'due_date' => ['required', 'date'],
            'comment' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function amount(array $data): float
    {
        return DebtAmount::parse($data['formatted_amount'])
            ?? throw ValidationException::withMessages(['formatted_amount' => 'Masukkan nominal positif dengan maksimal dua angka desimal.']);
    }

    private function authorizeOwner(Request $request, Receivable $receivable): void
    {
        abort_if((int) $receivable->user_id !== (int) $request->user()->id, 403);
    }
}
