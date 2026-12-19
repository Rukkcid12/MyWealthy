<?php

namespace App\Http\Controllers;

use App\Models\CashReceipt;
use App\Models\Receivable;
use App\Models\OpeningBalance;
use App\Support\CurrentAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CashReceiptController extends Controller
{
    /**
     * LIST PEMBAYARAN PIUTANG
     */
    public function index()
    {
        $userId = Auth::id();

        $cashReceipts = CashReceipt::with([
            'receivable.party:id,name',
            'openingBalance:id,name,bank_id'
        ])
            ->where('user_id', $userId)
            ->latest('paid_at')
            ->paginate(20);

        return view('cash-receipts.index', compact('cashReceipts'));
    }


    /**
     * FORM TAMBAH PEMBAYARAN
     */
    public function create()
    {
        $userId = Auth::id();

        // Semua piutang user
        $receivables = Receivable::with('party:id,name')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        // Semua akun kas/bank user
        $accounts = OpeningBalance::where('user_id', $userId)
            ->orderBy('name')
            ->get();

        return view('cash-receipts.create', compact('receivables', 'accounts'));
    }


    /**
     * SIMPAN PEMBAYARAN PIUTANG
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receivable_id'      => [
                'required',
                Rule::exists('receivables', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'amount'             => ['required', 'numeric', 'min:1'],
            'paid_at'            => ['required', 'date'],
            'note'               => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            CashReceipt::create([
                'user_id'            => Auth::id(),
                'receivable_id'      => $validated['receivable_id'],
                'opening_balance_id' => $validated['opening_balance_id'],
                'amount'             => $validated['amount'],
                'paid_at'            => $validated['paid_at'],
                'note'               => $validated['note'] ?? null,
            ]);

            $receivable = Receivable::findOrFail($validated['receivable_id']);
            $receivable->payment_amount += $validated['amount'];
            $receivable->save();
        });

        return redirect()
            ->route('cash-receipts.index')
            ->with('status', 'Pembayaran piutang berhasil disimpan.');
    }


    /**
     * FORM EDIT
     */
    public function edit(CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($cashReceipt);

        $userId = Auth::id();

        $receivables  = Receivable::where('user_id', $userId)->orderByDesc('id')->get();
        $accounts     = OpeningBalance::where('user_id', $userId)->orderBy('name')->get();

        return view('cash-receipts.edit', compact('cashReceipt', 'receivables', 'accounts'));
    }


    /**
     * UPDATE PEMBAYARAN PIUTANG
     */
    public function update(Request $request, CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($cashReceipt);

        $validated = $request->validate([
            'receivable_id'      => [
                'required',
                Rule::exists('receivables', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'opening_balance_id' => [
                'required',
                Rule::exists('opening_balances', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'amount'             => ['required', 'numeric', 'min:1'],
            'paid_at'            => ['required', 'date'],
            'note'               => ['nullable', 'string'],
        ]);

        $oldOpeningId = $cashReceipt->opening_balance_id;

        DB::transaction(function () use ($cashReceipt, $validated) {
            $oldRec = Receivable::find($cashReceipt->receivable_id);
            if ($oldRec) {
                $oldRec->payment_amount -= $cashReceipt->amount;
                $oldRec->save();
            }

            $cashReceipt->update([
                'receivable_id'      => $validated['receivable_id'],
                'opening_balance_id' => $validated['opening_balance_id'],
                'amount'             => $validated['amount'],
                'paid_at'            => $validated['paid_at'],
                'note'               => $validated['note'] ?? null,
            ]);

            $newRec = Receivable::findOrFail($validated['receivable_id']);
            $newRec->payment_amount += $validated['amount'];
            $newRec->save();
        });

        CurrentAmount::syncMany([$oldOpeningId, $validated['opening_balance_id']]);

        return redirect()
            ->route('cash-receipts.index')
            ->with('status', 'Pembayaran piutang berhasil diperbarui.');
    }


    /**
     * HAPUS PEMBAYARAN
     */
    public function destroy(CashReceipt $cashReceipt)
    {
        $this->authorizeOwner($cashReceipt);

        $openingId = $cashReceipt->opening_balance_id;

        DB::transaction(function () use ($cashReceipt) {
            $receivable = Receivable::find($cashReceipt->receivable_id);
            if ($receivable) {
                $receivable->payment_amount -= $cashReceipt->amount;
                $receivable->save();
            }

            $cashReceipt->delete();
        });

        CurrentAmount::sync((int) $openingId);

        return redirect()
            ->route('cash-receipts.index')
            ->with('status', 'Pembayaran piutang berhasil dihapus.');
    }


    /**
     * Proteksi owner
     */
    protected function authorizeOwner(CashReceipt $cashReceipt): void
    {
        if ((int) $cashReceipt->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }
}
