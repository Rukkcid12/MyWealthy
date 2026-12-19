<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Payable;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * LIST PEMBAYARAN
     */
    public function index()
    {
        $userId = Auth::id();

        $payments = Payment::with([
            'payable.party:id,name',
            'openingBalance:id,legal_number,name'
        ])
            ->where('user_id', $userId)
            ->latest('paid_at')
            ->paginate(20);

        return view('payment.index', compact('payments'));
    }


    /**
     * FORM CREATE
     */
    public function create()
    {
        $userId = Auth::id();

        $payables = Payable::with('party:id,name')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $accounts = OpeningBalance::where('user_id', $userId)
            ->orderBy('name')
            ->get();

        return view('payment.create', compact('payables', 'accounts'));
    }


    /**
     * STORE NEW PAYMENT
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'payable_id'         => ['required', Rule::exists('payables', 'id')],
            'opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')],
            'amount'             => ['required', 'numeric', 'min:1'],
            'paid_at'            => ['required', 'date'],
            'note'               => ['nullable', 'string'],
        ]);

        $payable = Payable::findOrFail($validated['payable_id']);

        // Cegah overpayment
        if ($validated['amount'] > $payable->outstanding_principal) {
            return back()->withErrors([
                'amount' => 'Jumlah pembayaran melebihi sisa hutang.'
            ]);
        }

        // Create payment → seluruh perhitungan diselesaikan oleh model Payment event
        Payment::create([
            'user_id'            => Auth::id(),
            'payable_id'         => $validated['payable_id'],
            'opening_balance_id' => $validated['opening_balance_id'],
            'amount'             => $validated['amount'],
            'paid_at'            => $validated['paid_at'],
            'note'               => $validated['note'],
        ]);

        return redirect()
            ->route('payment.index')
            ->with('status', 'Pembayaran Hutang berhasil disimpan.');
    }


    /**
     * FORM EDIT
     */
    public function edit(Payment $payment)
    {
        $this->authorizeOwner($payment);

        $userId = Auth::id();

        $payables = Payable::where('user_id', $userId)->orderByDesc('id')->get();
        $accounts = OpeningBalance::where('user_id', $userId)->orderBy('name')->get();

        return view('payment.edit', compact('payment', 'payables', 'accounts'));
    }


    /**
     * UPDATE PAYMENT
     */
    public function update(Request $request, Payment $payment)
    {
        $this->authorizeOwner($payment);

        $validated = $request->validate([
            'payable_id'         => ['required', Rule::exists('payables', 'id')],
            'opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')],
            'amount'             => ['required', 'numeric', 'min:1'],
            'paid_at'            => ['required', 'date'],
            'note'               => ['nullable', 'string'],
        ]);

        $payable = Payable::findOrFail($validated['payable_id']);

        // Hitung outstanding setelah mengembalikan payment lama dulu
        $outstandingAfterRestore =
            $payable->outstanding_principal + $payment->amount;

        if ($validated['amount'] > $outstandingAfterRestore) {
            return back()->withErrors([
                'amount' => 'Jumlah pembayaran melebihi sisa hutang.'
            ]);
        }

        $payment->update([
            'payable_id'         => $validated['payable_id'],
            'opening_balance_id' => $validated['opening_balance_id'],
            'amount'             => $validated['amount'],
            'paid_at'            => $validated['paid_at'],
            'note'               => $validated['note'],
        ]);

        return redirect()
            ->route('payment.index')
            ->with('status', 'Pembayaran Hutang berhasil diperbarui.');
    }


    /**
     * DELETE PAYMENT
     */
    public function destroy(Payment $payment)
    {
        $this->authorizeOwner($payment);

        $payment->delete();

        return redirect()
            ->route('payment.index')
            ->with('status', 'Pembayaran Hutang berhasil dihapus.');
    }


    /**
     * Proteksi owner
     */
    protected function authorizeOwner(Payment $payment): void
    {
        if ($payment->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
