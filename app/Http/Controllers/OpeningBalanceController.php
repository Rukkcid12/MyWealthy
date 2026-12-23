<?php

namespace App\Http\Controllers;

use App\Models\CashBank;
use App\Models\OpeningBalance;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpeningBalanceController extends Controller
{
    public function index(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $banks = CashBank::query()->with('user:id,name')->doesntHave('openingbalance')
            ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('bank_name')->get(['id', 'bank_name', 'bank_id', 'user_id']);

        $accounts = DataGrid::paginate(
            OpeningBalance::query()->with(['user:id,name', 'bank:id,bank_name,bank_id'])
                ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id)),
            $request,
            ['name', 'notes', 'bank.bank_id', 'user.name'],
            [
                'owner' => fn ($query, $value) => ctype_digit($value) ? $query->where('user_id', $value) : null,
            ],
            [
                'newest' => fn ($query) => $query->orderByDesc('effective_date')->orderByDesc('id'),
                'oldest' => fn ($query) => $query->orderBy('effective_date')->orderBy('id'),
            ],
            'newest',
            gridColumns: [
                'date' => ['field' => 'effective_date', 'type' => 'date'],
                'bank' => ['field' => 'name', 'type' => 'text'],
                'number' => ['field' => 'bank.bank_id', 'type' => 'text'],
                'owner' => ['field' => 'user.name', 'type' => 'text'],
                'amount' => ['field' => 'opening_amount', 'type' => 'number'],
            ],
        );

        return view('saldo.awal.index', compact('banks', 'accounts'));
    }

    public function store(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $bankRule = Rule::exists('cashbank', 'id');
        if (! $admin) $bankRule->where('user_id', (string) $request->user()->id);

        $data = $request->validate([
            'bank_id' => ['required', $bankRule],
            'opening_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'effective_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data) {
            $bank = CashBank::whereKey($data['bank_id'])->lockForUpdate()->firstOrFail();
            if (OpeningBalance::where('bank_id', $bank->id)->exists()) {
                throw ValidationException::withMessages(['bank_id' => 'Saldo awal untuk bank ini sudah pernah dibuat.']);
            }

            OpeningBalance::create([
                'bank_id' => $bank->id,
                'user_id' => $bank->user_id,
                'name' => $bank->bank_name,
                'category' => $bank->category === 'Tunai' ? 'Kas' : $bank->category,
                'opening_amount' => $data['opening_amount'],
                'current_amount' => $data['opening_amount'],
                'effective_date' => $data['effective_date'],
                'notes' => $data['notes'] ?? '',
            ]);
        });

        return redirect()->route('saldo.awal.index', ['tab' => 'history'])
            ->with('status', 'Saldo awal tercatat sebagai transaksi SA dan saldo bulanan diperbarui.');
    }

    /** Legacy JSON endpoint; scoped to the same accounts as the page. */
    public function table(Request $request)
    {
        $admin = $request->attributes->get('menuAccess')?->admin ?? false;
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $size = (int) $request->query('per_page', 50);
        $perPage = in_array($size, [10, 25, 50], true) ? $size : 50;

        $query = OpeningBalance::query()->with('user:id,name')
            ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($search !== '', fn ($query) => $query->where(function ($group) use ($search) {
                $group->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            }))
            ->orderByDesc('effective_date')->orderByDesc('id');

        return response()->json($query->paginate($perPage));
    }
}
