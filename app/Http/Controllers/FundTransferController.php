<?php

namespace App\Http\Controllers;

use App\Models\FundTransfer;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\DataGrid;

class FundTransferController extends Controller
{
    /**
     * Form pindah dana + riwayat singkat.
     */
    public function create(Request $request)
    {
        $accounts = OpeningBalance::query()
            ->with(['user:id,name', 'bank:id,bank_id'])
            ->orderBy('user_id')
            ->orderBy('name')
            ->get(['id', 'bank_id', 'name', 'current_amount', 'user_id']);

        $destinationAccounts = $accounts->map(function ($a) {
            $prefixLegal = $a->bank?->bank_id ? ($a->bank->bank_id . ' – ') : '';
            $ownerTag    = $a->user?->name ? ('[' . $a->user->name . '] ') : '';

            return (object) [
                'id' => $a->id,
                'name' => $a->name,
                'user_id' => $a->user_id,
                'dropdown_label' => $ownerTag . $prefixLegal . $a->name .
                    ' (Saldo: ' . number_format((float) $a->current_amount, 2, ',', '.') . ')',
            ];
        });
        $sourceAccounts = $destinationAccounts
            ->filter(fn ($account) => (string) $account->user_id === (string) $request->user()->id)
            ->values();

        $history = DataGrid::paginate(
            FundTransfer::query()->with([
                'fromAccount:id,name,user_id', 'fromAccount.user:id,name',
                'toAccount:id,name,user_id', 'toAccount.user:id,name',
            ]),
            $request,
            ['description', 'fromAccount.name', 'toAccount.name'],
            [
                'from_account' => fn ($query, $value) => ctype_digit($value) ? $query->where('from_opening_balance_id', $value) : null,
                'to_account' => fn ($query, $value) => ctype_digit($value) ? $query->where('to_opening_balance_id', $value) : null,
                'date_from' => fn ($query, $value) => $this->validDate($value) ? $query->whereDate('transaction_date', '>=', $value) : null,
                'date_to' => fn ($query, $value) => $this->validDate($value) ? $query->whereDate('transaction_date', '<=', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('transaction_date')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('transaction_date')->orderBy('id'),
                'amount_high' => fn ($query) => $query->orderByDesc('amount')->orderByDesc('id'),
                'amount_low' => fn ($query) => $query->orderBy('amount')->orderByDesc('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'transaction_date', 'type' => 'date'],
                'from_account' => ['field' => 'fromAccount.name', 'type' => 'text'],
                'to_account' => ['field' => 'toAccount.name', 'type' => 'text'],
                'amount' => ['field' => 'amount', 'type' => 'number'],
                'description' => ['field' => 'description', 'type' => 'text'],
            ],
        );

        // KIRIM variabel persis seperti yang blade pakai
        $fundTransfer = null;
        return view('pindah-dana.create', compact('sourceAccounts', 'destinationAccounts', 'history', 'fundTransfer'));
    }

    public function index(Request $request)
    {
        return redirect()->route('pindah-dana.create', array_merge($request->query(), ['tab' => 'history']));
    }

    public function history(Request $request)
    {
        return $this->index($request);
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * Simpan pindah dana.
     */
    public function store(Request $request)
    {
        $validated = $this->validatedTransfer($request);
        DB::transaction(fn () => FundTransfer::create([
            'user_id'                 => $request->user()->id,
            'from_opening_balance_id' => $validated['from_opening_balance_id'],
            'to_opening_balance_id'   => $validated['to_opening_balance_id'],
            'transaction_date'        => $validated['transaction_date'],
            'amount'                  => $validated['amount_raw'],
            'description'             => $validated['description'] ?? '',
        ]));

        return redirect()->route('pindah-dana.create', ['tab' => 'history'])
            ->with('status', 'Pindah dana berhasil dicatat.');
    }

    public function update(Request $request, $id)
    {
        $validated = $this->validatedTransfer($request);
        $userId = $request->user()->id;

        DB::transaction(function () use ($id, $validated, $userId) {
            $ft = FundTransfer::where('user_id', $userId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(OpeningBalance::whereKey($ft->from_opening_balance_id)
                ->where('user_id', $userId)->exists(), 403);
            $ft->update([
                'from_opening_balance_id' => $validated['from_opening_balance_id'],
                'to_opening_balance_id'   => $validated['to_opening_balance_id'],
                'amount'                  => $validated['amount_raw'],
                'transaction_date'        => $validated['transaction_date'],
                'description'             => $validated['description'] ?? '',
            ]);
        });

        return redirect()->route('pindah-dana.create', ['tab' => 'history'])->with('status', 'Perubahan transfer tersimpan.');
    }

    public function destroy(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $userId = $request->user()->id;
            $fundTransfer = FundTransfer::where('user_id', $userId)->whereKey($id)
                ->lockForUpdate()->firstOrFail();
            abort_unless(OpeningBalance::whereKey($fundTransfer->from_opening_balance_id)
                ->where('user_id', $userId)->exists(), 403);
            $fundTransfer->delete();
        });

        return back()->with('status', 'Transaksi pindah dana berhasil dihapus dan saldo akun telah dikoreksi.');
    }


    private function validatedTransfer(Request $request): array
    {
        return $request->validate([
            'from_opening_balance_id' => [
                'required', Rule::exists('opening_balances', 'id')->where('user_id', (string) $request->user()->id),
            ],
            'to_opening_balance_id' => [
                'required', 'different:from_opening_balance_id', Rule::exists('opening_balances', 'id'),
            ],
            'amount_raw' => ['required', 'numeric', 'min:0.01', 'decimal:0,2', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
