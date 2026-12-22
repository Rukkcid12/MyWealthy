<?php

namespace App\Http\Controllers;

use App\Models\FundTransfer;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\CurrentAmount;
use App\Support\DataGrid;

class FundTransferController extends Controller
{
    /**
     * Form pindah dana + riwayat singkat.
     */
    public function create(Request $request)
    {
        // TIDAK ADA FILTER OWNER: tampilkan SEMUA akun
        $raw = OpeningBalance::query()
            ->orderBy('user_id')
            ->orderBy('name')
            ->get(['id', 'bank_id', 'name', 'current_amount', 'user_id']);

        $sourceAccounts = $raw->map(function ($a) {
            $prefixLegal = $a->bank_id ? ($a->bank_id . ' – ') : '';
            $ownerTag    = $a->user_id ? ('[' . $a->user_id . '] ') : '';

            return (object) [
                'id' => $a->id,
                'name' => $a->name,
                'dropdown_label' => $ownerTag . $prefixLegal . $a->name .
                    ' (Saldo: ' . number_format((float) $a->current_amount, 2, ',', '.') . ')',
            ];
        });


        // Tujuan pakai list yang sama
        $destinationAccounts = $sourceAccounts;

        $history = DataGrid::paginate(
            FundTransfer::query()->with(['fromAccount:id,name', 'toAccount:id,name']),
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
        //  VALIDASI TANPA FILTER OWNER: cukup pastikan id akun ada
        $validated = $request->validate([
            'from_opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')],
            'to_opening_balance_id'   => ['required', 'different:from_opening_balance_id', Rule::exists('opening_balances', 'id')],
            'amount_raw'              => ['required', 'numeric', 'min:0.01'],
            'transaction_date'        => ['required', 'date'],
            'description'             => ['nullable', 'string'],
        ]);
        FundTransfer::create([
            'user_id'                 => Auth::id(),
            'from_opening_balance_id' => $validated['from_opening_balance_id'],
            'to_opening_balance_id'   => $validated['to_opening_balance_id'],
            'transaction_date'        => $validated['transaction_date'],
            'amount'                  => $validated['amount_raw'],
            'description'             => $validated['description'] ?? null,
        ]);

        CurrentAmount::syncMany([
            $validated['from_opening_balance_id'],
            $validated['to_opening_balance_id'],
        ]);

        return redirect()->route('pindah-dana.create', ['tab' => 'history'])
            ->with('status', 'Pindah dana berhasil dicatat.');
    }

    public function edit($id)
    {
        // Ambil model (jika ingin batasi owner, tambahkan where('user_id', Auth::id()))
        $fundTransfer = FundTransfer::with(['fromAccount:id,bank_id,name', 'toAccount:id,bank_id,name'])
            ->findOrFail($id);

        // Ambil daftar akun untuk dropdown (sama dengan create())
        $raw = OpeningBalance::query()
            ->orderBy('user_id')
            ->orderBy('name')
            ->get(['id', 'name', 'current_amount', 'bank_id', 'owner_name']);

        $sourceAccounts  = $raw->map(function ($a) {
            $prefixLegal = $a->bank_id ? ($a->bank_id . ' – ') : '';
            $ownerTag    = $a->owner_name ? ('[' . $a->owner_name . '] ') : '';
            return (object) [
                'id'             => $a->id,
                'dropdown_label' => $ownerTag . $prefixLegal . $a->name .
                    ' (Saldo: ' . number_format((float) $a->current_amount, 2, ',', '.') . ')',
            ];
        });

        $destinationAccounts = $sourceAccounts;

        // Kirim ke view edit (gantikan nama view jika berbeda)
        return view('pindah-dana.create', compact('fundTransfer', 'sourceAccounts', 'destinationAccounts'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'from_opening_balance_id' => ['required', Rule::exists('opening_balances', 'id')],
            'to_opening_balance_id'   => ['required', 'different:from_opening_balance_id', Rule::exists('opening_balances', 'id')],
            'amount_raw'              => ['required', 'numeric', 'min:0.01'],
            'transaction_date'        => ['required', 'date'],
            'description'             => ['nullable', 'string'],
        ]);

        $ft = FundTransfer::findOrFail($id);
        $oldAccountIds = [$ft->from_opening_balance_id, $ft->to_opening_balance_id];

        DB::transaction(function () use ($ft, $validated) {
            $ft->update([
                'from_opening_balance_id' => $validated['from_opening_balance_id'],
                'to_opening_balance_id'   => $validated['to_opening_balance_id'],
                'amount'                  => (float) $validated['amount_raw'],
                'transaction_date'        => $validated['transaction_date'],
                'description'             => $validated['description'] ?? null,
            ]);
        });

        // Perubahan akun memengaruhi akun lama dan akun baru.
        CurrentAmount::syncMany([...$oldAccountIds, $validated['from_opening_balance_id'], $validated['to_opening_balance_id']]);

        return redirect()->route('pindah-dana.create', ['tab' => 'history'])->with('status', 'Perubahan transfer tersimpan.');
    }

    public function destroy($id)
    {
        $userId = Auth::id();

        // 1. Cari transaksi berdasarkan ID dan user_id
        $fundTransfer = FundTransfer::where('user_id', $userId)->findOrFail($id);

        // 2. Ambil ID akun yang terlibat sebelum dihapus
        $fromId = (int)$fundTransfer->from_opening_balance_id;
        $toId   = (int)$fundTransfer->to_opening_balance_id;

        // 3. Eksekusi penghapusan di dalam transaksi database
        DB::transaction(fn() => $fundTransfer->delete());

        // 4. Hitung ulang saldo kedua akun (CurrentAmount::syncMany)
        // Recalc ini akan mengembalikan saldo kedua akun ke kondisi sebelum transfer
        CurrentAmount::syncMany([$fromId, $toId]);

        return back()->with('status', 'Transaksi pindah dana berhasil dihapus dan saldo akun telah dikoreksi.');
    }


    /**
     * (Opsional) API list JSON.
     */
    public function list(Request $request)
    {
        $perPage = $request->integer('per_page', 25);

        $query = FundTransfer::query()
            ->with(['fromBank:id,name', 'toBank:id,name'])
            ->latest('transaction_date')
            ->latest('id');

        return response()->json($query->paginate($perPage));
    }
}
