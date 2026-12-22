<?php

namespace App\Http\Controllers;

use App\Models\CashBank;
use App\Models\OpeningBalance;
use App\Models\User;
use App\Support\CurrentAmount;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashBankController extends Controller
{
    public function index(Request $request)
    {
        $cashbank = DataGrid::paginate(
            CashBank::query()->with('user:id,name,email')->withExists(['openingbalance', 'incomes', 'expenses', 'receivables', 'payables']),
            $request,
            ['bank_name', 'bank_id', 'user.name', 'user.email'],
            [
                'owner' => fn ($query, $value) => ctype_digit($value) ? $query->where('user_id', $value) : null,
                'category' => fn ($query, $value) => in_array($value, ['Bank', 'E-Wallet', 'Tunai', 'Lainnya'], true) ? $query->where('category', $value) : null,
            ],
            [
                'name' => fn ($query) => $query->orderBy('bank_name')->orderBy('id'),
                'newest' => fn ($query) => $query->orderByDesc('id'),
            ],
            'name',
            gridColumns: [
                'bank' => ['field' => 'bank_name', 'type' => 'text'],
                'number' => ['field' => 'bank_id', 'type' => 'text'],
                'owner' => ['field' => 'user.name', 'type' => 'text'],
                'category' => ['field' => 'category', 'type' => 'text'],
            ],
        );

        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $selectedUserId = $request->query('user_id', $request->query('owner'));
        $selectedUser = is_scalar($selectedUserId) && ctype_digit((string) $selectedUserId)
            ? $users->firstWhere('id', (int) $selectedUserId) : null;

        return view('cashbank.index', [
            'cashbank' => $cashbank,
            'users'    => $users,
            'selectedUser' => $selectedUser,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_id'   => ['nullable', 'string', 'max:50'],
            'user_id'   => ['required', 'integer', Rule::exists('users', 'id')],
            'category'  => ['required', Rule::in(['Bank', 'E-Wallet', 'Tunai', 'Lainnya'])],
        ]);

        $data['bank_id'] ??= '';
        $bank = CashBank::create($data);

        if ($request->attributes->get('menuAccess')?->allows('saldo.awal.index')) {
            return redirect()->route('saldo.awal.index', ['bank_id' => $bank->id])
                ->with('status', 'Master bank berhasil dibuat. Masukkan saldo awal, termasuk 0 jika belum ada saldo.');
        }

        return redirect()->route('cashbank.index', ['owner' => $data['user_id']])
            ->with('status', 'Master bank berhasil ditambahkan untuk akun pengguna yang dipilih.');
    }

    public function update(Request $request, CashBank $cashbank)
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_id'   => ['nullable', 'string', 'max:50'],
            'user_id'   => ['required', 'integer', Rule::exists('users', 'id')],
            'category'  => ['required', Rule::in(['Bank', 'E-Wallet', 'Tunai', 'Lainnya'])],
        ]);

        if ((string) $cashbank->user_id !== (string) $validated['user_id'] && $this->isInUse($cashbank)) {
            throw ValidationException::withMessages(['user_id' => 'Pemilik tidak dapat diubah karena bank ini sudah digunakan pada saldo awal atau transaksi.']);
        }

        $validated['bank_id'] ??= '';
        DB::transaction(function () use ($cashbank, $validated) {
            $cashbank->update($validated);
            foreach (OpeningBalance::where('bank_id', $cashbank->id)->get(['id']) as $account) {
                DB::table('opening_balances')->where('id', $account->id)->update(['name' => $cashbank->bank_name]);
                CurrentAmount::sync((int) $account->id);
            }
        });

        return back()->with('status', 'Master bank diperbarui.');
    }

    public function destroy(CashBank $cashbank)
    {
        if ($this->isInUse($cashbank)) {
            return back()->withErrors('Master bank tidak dapat dihapus karena sudah digunakan oleh saldo awal atau transaksi.');
        }

        $cashbank->delete();

        return back()->with('status', 'Master bank dihapus.');
    }

    private function isInUse(CashBank $cashbank): bool
    {
        return $cashbank->openingbalance()->exists()
            || $cashbank->incomes()->exists()
            || $cashbank->expenses()->exists()
            || $cashbank->receivables()->exists()
            || $cashbank->payables()->exists();
    }
}
