<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Support\DataGrid;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersonController extends Controller
{
    public function index(Request $request)
    {
        $people = DataGrid::paginate(
            Person::query()->withExists(['payables', 'receivables', 'receivedGifts', 'givenGifts']),
            $request,
            ['name', 'email', 'phone', 'relation'],
            [
                'role' => function ($query, $value) {
                    match ($value) {
                        'debtor' => $query->whereHas('receivables'),
                        'creditor' => $query->whereHas('payables'),
                        'gift_giver' => $query->whereHas('receivedGifts'),
                        'gift_receiver' => $query->whereHas('givenGifts'),
                        default => null,
                    };
                },
            ],
            [
                'name' => fn ($query) => $query->orderBy('name')->orderBy('id'),
                'newest' => fn ($query) => $query->orderByDesc('id'),
            ],
            'name',
            gridColumns: [
                'name' => ['field' => 'name', 'type' => 'text'],
                'phone' => ['field' => 'phone', 'type' => 'text'],
                'email' => ['field' => 'email', 'type' => 'text'],
                'relation' => ['field' => 'relation', 'type' => 'text'],
            ],
        );

        return view('master-parties.index', [
            'rows' => $people,
            'title' => 'Kontak',
            'description' => 'Satu kontak untuk utang, piutang, dan hadiah. Peran mengikuti riwayat transaksi.',
            'routeName' => 'people',
        ]);
    }

    public function show(Person $person)
    {
        $person->loadCount(['payables', 'receivables', 'receivedGifts', 'givenGifts']);
        $history = $person->gifts()->with(['originalGift'])->withCount('replies')->orderByDesc('gift_date')->orderByDesc('id')->get();
        $receivedCount = $history->where('direction', 'received')->count();
        $givenCount = $history->where('direction', 'given')->count();
        $notYetCount = $history->where('direction', 'received')
            ->filter(fn ($gift) => ! $gift->reply_to_gift_id && ! $gift->closed_at)->count();

        return view('people.show', compact('person', 'history', 'receivedCount', 'givenCount', 'notYetCount'));
    }

    public function store(Request $request)
    {
        Person::create($this->validated($request));

        return back()->with('status', 'Kontak berhasil ditambahkan.');
    }

    public function update(Request $request, Person $person)
    {
        $person->update($this->validated($request, $person));

        return back()->with('status', 'Kontak berhasil diperbarui.');
    }

    public function destroy(Person $person)
    {
        if ($person->payables()->exists() || $person->receivables()->exists() || $person->gifts()->exists()) {
            return back()->withErrors('Kontak sudah dipakai pada transaksi dan tidak dapat dihapus.');
        }

        $person->delete();

        return back()->with('status', 'Kontak berhasil dihapus.');
    }

    private function validated(Request $request, ?Person $person = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('people', 'phone')->ignore($person?->id)],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('people', 'email')->ignore($person?->id)],
            'relation' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:191'],
        ]);
    }
}
