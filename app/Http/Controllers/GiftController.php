<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGiftRequest;
use App\Http\Requests\UpdateGiftRequest;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Gift;
use App\Models\OpeningBalance;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GiftController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['received', 'given'], true) ? $request->query('tab') : 'received';
        $query = Gift::with(['person', 'originalGift', 'expense.openingBalance'])
            ->withCount('replies')->where('direction', $tab);

        if ($request->filled('person_id')) $query->where('person_id', $request->query('person_id'));
        if ($request->filled('gift_type')) $query->where('gift_type', $request->query('gift_type'));
        if (is_string($request->query('q')) && trim($request->query('q')) !== '') {
            $search = mb_substr(trim($request->query('q')), 0, 100);
            $query->where(function ($match) use ($search) {
                $match->where('event', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('person', fn ($person) => $person->where('name', 'like', "%{$search}%"));
            });
        }

        $status = $request->query('status');
        if ($tab === 'received' && in_array($status, ['open', 'closed', 'not_yet', 'replied'], true)) {
            $query->whereNull('reply_to_gift_id');
            if ($status === 'closed') $query->whereNotNull('closed_at');
            elseif ($status === 'replied') $query->whereHas('replies');
            else $query->whereNull('closed_at')->when($status === 'not_yet', fn ($q) => $q->whereDoesntHave('replies'));
        }

        $requestedSize = (int) $request->query('per_page', 50);
        $perPage = in_array($requestedSize, [10, 25, 50], true) ? $requestedSize : 50;
        $gifts = $query->orderByDesc('gift_date')->orderByDesc('id')->paginate($perPage)->withQueryString();

        return view('gifts.index', [
            'gifts' => $gifts,
            'people' => Person::orderBy('name')->get(),
            'tab' => $tab,
            'receivedTotal' => Gift::where('direction', 'received')->whereNull('reply_to_gift_id')->count(),
            'receivedNotYet' => Gift::outstanding()->count(),
            'receivedReplied' => Gift::where('direction', 'received')->whereNull('reply_to_gift_id')->whereNotNull('closed_at')->count(),
            'givenTotal' => Gift::where('direction', 'given')->count(),
        ]);
    }

    public function create(Request $request)
    {
        $direction = in_array($request->query('direction'), ['received', 'given'], true) ? $request->query('direction') : 'received';
        $personId = $request->query('person_id');

        return view('gifts.create', $this->formData($request->user()->id) + compact('direction', 'personId'));
    }

    public function store(StoreGiftRequest $request)
    {
        $gift = $this->saveGift($request->validated(), $request);

        return $this->afterSave($gift, 'Hadiah berhasil dicatat.');
    }

    public function edit(Gift $gift)
    {
        $gift->load(['originalGift', 'expense']);

        return view('gifts.edit', $this->formData($gift->user_id, $gift) + compact('gift'));
    }

    public function update(UpdateGiftRequest $request, Gift $gift)
    {
        $oldParentId = $gift->reply_to_gift_id;
        $gift = $this->saveGift($request->validated(), $request, $gift);

        return $this->afterSave($gift, 'Hadiah berhasil diperbarui.', $oldParentId !== $gift->reply_to_gift_id);
    }

    public function destroy(Gift $gift)
    {
        if ($gift->replies()->exists()) {
            return back()->withErrors('Hadiah induk yang memiliki balasan tidak dapat dihapus.');
        }
        $tab = $gift->direction;
        $gift->delete();

        return to_route('gifts.index', ['tab' => $tab])->with('status', 'Hadiah berhasil dihapus.');
    }

    public function replyForm(Request $request, Gift $gift)
    {
        if ($gift->direction !== 'received' || $gift->reply_to_gift_id) abort(404);
        if ($gift->closed_at) {
            return to_route('gifts.index', ['tab' => 'received', 'status' => 'closed'])
                ->with('status', 'Kode hadiah ini sudah ditutup. Buka kembali jika ingin menambah balasan.');
        }

        return view('gifts.reply', $this->formData($request->user()->id) + compact('gift'));
    }

    public function replyStore(StoreGiftRequest $request, Gift $gift)
    {
        if ($gift->direction !== 'received' || $gift->reply_to_gift_id) abort(404);
        $data = $request->validated();
        $data['person_id'] = $gift->person_id;
        $data['direction'] = 'given';
        $data['reply_to_gift_id'] = $gift->id;
        $this->saveGift($data, $request);

        return to_route('people.show', $gift->person_id)
            ->with('status', 'Hadiah balasan berhasil dicatat.')
            ->with('ask_close_gift_id', $gift->id);
    }

    public function close(Gift $gift)
    {
        if ($gift->direction !== 'received' || $gift->reply_to_gift_id) abort(404);
        $gift->update(['closed_at' => now()]);

        return to_route('gifts.index', ['tab' => 'received', 'status' => 'closed'])
            ->with('status', $gift->code.' sudah impas dan tidak lagi outstanding.');
    }

    public function reopen(Gift $gift)
    {
        if ($gift->direction !== 'received' || $gift->reply_to_gift_id) abort(404);
        $gift->update(['closed_at' => null]);

        return to_route('gifts.index', ['tab' => 'received', 'status' => 'open'])
            ->with('status', $gift->code.' kembali outstanding.');
    }

    private function formData(int|string $ownerId, ?Gift $current = null): array
    {
        $parents = Gift::with('person')->whereNull('reply_to_gift_id')
            ->where(function ($query) use ($current) {
                $query->whereNull('closed_at');
                if ($current?->reply_to_gift_id) $query->orWhereKey($current->reply_to_gift_id);
            })->orderByDesc('gift_date')->orderByDesc('id')->get();

        return [
            'people' => Person::orderBy('name')->get(),
            'parents' => $parents,
            'expenses' => Expense::withoutGlobalScopes()->where('user_id', $ownerId)
                ->where(fn ($query) => $query->whereNull('deleted_at')
                    ->when($current?->expense_id, fn ($q) => $q->orWhereKey($current->expense_id)))
                ->with('openingBalance:id,name')->orderByDesc('transaction_date')->orderByDesc('id')->get(),
            'accounts' => OpeningBalance::where('user_id', $ownerId)->orderBy('name')->get(['id', 'name', 'bank_id']),
            'expenseTypes' => ExpenseType::orderBy('name')->get(['id', 'name']),
            'canCreateExpense' => (string) $ownerId === (string) auth()->id(),
        ];
    }

    private function saveGift(array $data, Request $request, ?Gift $gift = null): Gift
    {
        return DB::transaction(function () use ($data, $request, $gift) {
            $giving = $data['direction'] === 'given';
            $action = $data['expense_action'] ?? 'none';
            if (! $giving && $action !== 'none') {
                throw ValidationException::withMessages(['expense_action' => 'Hadiah diterima tidak dapat menjadi pengeluaran.']);
            }
            if ($gift && $gift->replies()->exists()
                && ($gift->direction !== $data['direction'] || (int) $gift->person_id !== (int) $data['person_id'])) {
                throw ValidationException::withMessages(['direction' => 'Arah dan kontak hadiah induk yang sudah memiliki balasan tidak dapat diubah.']);
            }

            $parentId = $data['reply_to_gift_id'] ?? null;
            if ($parentId) {
                $parent = Gift::whereKey($parentId)->lockForUpdate()->first();
                if (! $parent || $parent->reply_to_gift_id || $parent->direction === $data['direction']
                    || (int) $parent->person_id !== (int) $data['person_id']
                    || ($parent->closed_at && (int) $gift?->reply_to_gift_id !== (int) $parentId)
                    || $parent->id === $gift?->id) {
                    throw ValidationException::withMessages(['reply_to_gift_id' => 'Kode induk harus terbuka, berasal dari kontak yang sama, dan berlawanan arah.']);
                }
                if ($giving && $parent->direction === 'received'
                    && (int) $gift?->reply_to_gift_id !== (int) $parentId
                    && ! ($request->attributes->get('menuAccess')?->allows('gifts.reply.store') ?? false)) {
                    abort(403);
                }
            }

            $expenseId = null;
            if ($giving && $action === 'link') {
                $expenseId = (int) $data['expense_id'];
            } elseif ($giving && $action === 'create') {
                if ($gift && (string) $gift->user_id !== (string) $request->user()->id) {
                    throw ValidationException::withMessages(['expense_action' => 'Pengeluaran baru hanya dapat dibuat oleh pemilik hadiah.']);
                }
                $account = OpeningBalance::where('user_id', $request->user()->id)
                    ->findOrFail($data['new_expense_opening_balance_id']);
                $expense = Expense::create([
                    'user_id' => $request->user()->id,
                    'opening_balance_id' => $account->id,
                    'bank_id' => $account->bank_id,
                    'expense_type_id' => $data['new_expense_type_id'],
                    'transaction_date' => $data['new_expense_date'],
                    'amount' => $data['new_expense_amount'],
                    'description' => ($data['new_expense_description'] ?? null)
                        ?: 'Hadiah untuk '.Person::findOrFail($data['person_id'])->name,
                ]);
                $expenseId = $expense->id;
                $data['gift_date'] ??= $data['new_expense_date'];
            }

            foreach (['expense_action', 'new_expense_opening_balance_id', 'new_expense_type_id',
                'new_expense_amount', 'new_expense_date', 'new_expense_description'] as $field) unset($data[$field]);
            $data['expense_id'] = $expenseId;
            $data['gift_type'] = $data['gift_type'] ?? 'item';
            $data['reply_to_gift_id'] = $parentId;
            if ($gift?->direction === 'received' && $data['direction'] === 'given') $data['closed_at'] = null;

            if ($gift) {
                $gift->update($data);
                return $gift->refresh();
            }

            $data['user_id'] = $request->user()->id;
            return Gift::create($data);
        });
    }

    private function afterSave(Gift $gift, string $message, bool $prompt = true)
    {
        $redirect = to_route('gifts.index', ['tab' => $gift->direction])->with('status', $message);
        if ($prompt && $gift->direction === 'given' && $gift->reply_to_gift_id && $gift->originalGift?->direction === 'received'
            && ! $gift->originalGift->closed_at) {
            $redirect->with('ask_close_gift_id', $gift->reply_to_gift_id);
        }

        return $redirect;
    }
}
