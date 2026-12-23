<?php

namespace App\Http\Controllers;

use App\Models\Creditur;
use App\Models\OpeningBalance;
use App\Models\Payable;
use App\Support\DataGrid;
use App\Support\DebtAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayableController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $payables = DataGrid::paginate(
            Payable::query()->with(['party:id,name', 'openingBalance.bank:id,bank_name,bank_id'])
                ->withSum('payments as settled_amount', 'amount')->where('user_id', $userId),
            $request,
            ['comment', 'party.name', 'openingBalance.name'],
            [
                'party' => fn ($query, $value) => ctype_digit($value) ? $query->where('creditor_party_id', $value) : null,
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
        $parties = Creditur::query()->orderBy('name')->get(['id', 'name']);
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $userId)->orderBy('name')->get();
        $editing = null;
        if ($request->filled('edit')) {
            abort_unless($request->attributes->get('menuAccess')?->allows('hp.payables.update'), 403);
            $id = $request->query('edit');
            abort_unless(is_string($id) && ctype_digit($id), 404);
            $editing = Payable::query()->where('user_id', $userId)->findOrFail($id);
        }

        return view('hp.payables.index', compact('payables', 'parties', 'accounts', 'editing'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $amount = $this->amount($data);
        $userId = $request->user()->id;
        $account = OpeningBalance::query()->where('user_id', $userId)
            ->findOrFail($data['opening_balance_id']);

        DB::transaction(function () use ($data, $amount, $userId, $account) {
            Payable::create([
                'user_id' => $userId,
                'opening_balance_id' => $account->id,
                'bank_id' => $account->bank_id,
                'creditor_party_id' => $data['creditor_party_id'],
                'transaction_date' => $data['transaction_date'],
                'loan_amount' => $amount,
                'payment_amount' => 0,
                'due_date' => $data['due_date'],
                'status' => 'pending',
                'comment' => $data['comment'] ?? '',
            ]);
        });

        return redirect()->route('hp.payables.index', ['tab' => 'history'])->with('status', 'Utang tercatat sebagai HM dan saldo bank diperbarui.');
    }

    public function update(Request $request, Payable $payable)
    {
        $this->authorizeOwner($request, $payable);
        $data = $this->validated($request);
        $amount = $this->amount($data);
        $account = OpeningBalance::query()->where('user_id', $request->user()->id)
            ->findOrFail($data['opening_balance_id']);

        DB::transaction(function () use ($payable, $data, $amount, $account, $request) {
            $current = Payable::query()->where('user_id', $request->user()->id)
                ->whereKey($payable->id)->lockForUpdate()->firstOrFail();
            if ((int) round($amount * 100) < (int) round($current->total_paid * 100)) {
                throw ValidationException::withMessages(['formatted_amount' => 'Pokok utang tidak boleh lebih kecil dari total pembayaran.']);
            }
            $current->update([
                'opening_balance_id' => $account->id,
                'bank_id' => $account->bank_id,
                'creditor_party_id' => $data['creditor_party_id'],
                'transaction_date' => $data['transaction_date'],
                'loan_amount' => $amount,
                'due_date' => $data['due_date'],
                'comment' => $data['comment'] ?? '',
            ]);
        });

        return redirect()->route('hp.payables.index', ['tab' => 'history'])->with('status', 'Utang dan jurnal HM diperbarui.');
    }

    public function destroy(Request $request, Payable $payable)
    {
        $this->authorizeOwner($request, $payable);
        DB::transaction(function () use ($payable, $request) {
            $current = Payable::query()->where('user_id', $request->user()->id)
                ->whereKey($payable->id)->lockForUpdate()->firstOrFail();
            if ($current->payments()->exists()) {
                throw ValidationException::withMessages(['payable' => 'Utang dengan pembayaran aktif tidak dapat dihapus.']);
            }
            $current->delete();
        });

        return redirect()->route('hp.payables.index', ['tab' => 'history'])->with('status', 'Utang dihapus dan saldo bank diperbarui.');
    }

    public function updateDueDate(Request $request, Payable $payable)
    {
        $this->authorizeOwner($request, $payable);
        $data = $request->validate(['due_date' => ['required', 'date']]);
        $payable->update($data);

        return back()->with('status', 'Jatuh tempo utang diperbarui.');
    }

    public function pay(Request $request, Payable $payable)
    {
        $this->authorizeOwner($request, $payable);
        $request->merge(['payable_id' => $payable->id]);

        return app(PaymentController::class)->store($request);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'creditor_party_id' => ['required', Rule::exists('crediturs', 'id')],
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

    private function authorizeOwner(Request $request, Payable $payable): void
    {
        abort_if((int) $payable->user_id !== (int) $request->user()->id, 403);
    }
}
