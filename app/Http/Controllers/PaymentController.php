<?php

namespace App\Http\Controllers;

use App\Models\OpeningBalance;
use App\Models\Payable;
use App\Models\Payment;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $payments = DataGrid::paginate(
            Payment::query()->with(['payable.party:id,name', 'openingBalance.bank:id,bank_name,bank_id'])
                ->where('user_id', $userId),
            $request,
            ['note', 'reference', 'openingBalance.name'],
            [
                'payable' => fn ($query, $value) => ctype_digit($value) ? $query->where('payable_id', $value) : null,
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
        $payables = Payable::query()->with('party:id,name')->where('user_id', $userId)->orderByDesc('id')->get();
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')->where('user_id', $userId)->orderBy('name')->get();

        return view('payment.index', compact('payments', 'payables', 'accounts'));
    }

    public function create(Request $request)
    {
        $payables = Payable::query()->with('party:id,name')->where('user_id', $request->user()->id)
            ->orderByDesc('id')->get()->filter(fn (Payable $item) => $item->outstanding_principal > 0);
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $request->user()->id)->orderBy('name')->get();

        return view('payment.create', compact('payables', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request) {
            $payable = Payable::query()->where('user_id', $request->user()->id)
                ->whereKey($data['payable_id'])->lockForUpdate()->firstOrFail();
            $this->ensureRemaining($payable, $data['amount']);
            Payment::create($data + ['user_id' => $request->user()->id]);
        });

        return redirect()->route('payment.index')->with('status', 'Pembayaran utang tercatat sebagai HK.');
    }

    public function edit(Request $request, Payment $payment)
    {
        $this->authorizeOwner($request, $payment);
        $payables = Payable::query()->with('party:id,name')->where('user_id', $request->user()->id)->orderByDesc('id')->get();
        $accounts = OpeningBalance::query()->with('bank:id,bank_name,bank_id')
            ->where('user_id', $request->user()->id)->orderBy('name')->get();

        return view('payment.edit', compact('payment', 'payables', 'accounts'));
    }

    public function update(Request $request, Payment $payment)
    {
        $this->authorizeOwner($request, $payment);
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request, $payment) {
            $current = Payment::whereKey($payment->id)->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            $ids = array_unique([(int) $current->payable_id, (int) $data['payable_id']]);
            sort($ids);
            $payables = Payable::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $payables->get((int) $data['payable_id']);
            if (! $target || (int) $target->user_id !== (int) $request->user()->id) abort(404);
            $this->ensureRemaining($target, $data['amount'], $current->id);
            $current->update($data);
        });

        return redirect()->route('payment.index')->with('status', 'Pembayaran utang dan jurnal HK diperbarui.');
    }

    public function destroy(Request $request, Payment $payment)
    {
        $this->authorizeOwner($request, $payment);
        DB::transaction(function () use ($request, $payment) {
            $current = Payment::whereKey($payment->id)->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            Payable::whereKey($current->payable_id)->lockForUpdate()->first();
            $current->delete();
        });

        return redirect()->route('payment.index')->with('status', 'Pembayaran utang dihapus dan saldo diperbarui.');
    }

    private function validated(Request $request): array
    {
        $userId = $request->user()->id;
        return $request->validate([
            'payable_id' => ['required', Rule::exists('payables', 'id')->where(fn ($query) =>
                $query->where('user_id', $userId)->whereNull('deleted_at'))],
            'opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')->where('user_id', (string) $userId)],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function ensureRemaining(Payable $payable, mixed $amount, ?int $excludePaymentId = null): void
    {
        $paid = Payment::query()->where('payable_id', $payable->id)
            ->when($excludePaymentId, fn ($query) => $query->where('id', '!=', $excludePaymentId))->sum('amount');
        $remainingCents = (int) round(((float) $payable->loan_amount - (float) $paid) * 100);
        $amountCents = (int) round((float) $amount * 100);
        if ($amountCents > $remainingCents) {
            throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran melebihi sisa utang.']);
        }
    }

    private function authorizeOwner(Request $request, Payment $payment): void
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) abort(403);
    }
}
