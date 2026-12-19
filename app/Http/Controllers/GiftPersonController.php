<?php

namespace App\Http\Controllers;

use App\Models\Gift;        // ✅ TAMBAHKAN INI
use App\Models\GiftPerson;
use Illuminate\Http\Request;

class GiftPersonController extends Controller
{
    public function index(Request $request)
    {
        $q = GiftPerson::query();

        if ($request->filled('q')) {
            $q->where('name', 'like', '%' . $request->q . '%');
        }

        $people = $q->orderBy('name')->paginate(20)->withQueryString();

        return view('gift-people.index', compact('people'));
    }

    public function create()
    {
        return view('gift-people.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
        ]);
    
        $data['user_id'] = auth()->id(); // ✅ WAJIB supaya tidak error
    
        GiftPerson::create($data);
    
        return redirect()->route('gift-people.index')
            ->with('status', 'Orang kado berhasil ditambahkan.');
    }


    public function show(GiftPerson $giftPerson)
    {
        // Ambil semua kado orang ini + relasi untuk linking (reply & originalGift)
        $history = Gift::where('gift_person_id', $giftPerson->id)
            ->with(['reply', 'originalGift'])
            ->orderByDesc('gift_date')
            ->orderByDesc('id')
            ->get();

        $receivedCount = $history->where('direction', 'received')->count();
        $givenCount    = $history->where('direction', 'given')->count();

        // hanya untuk received yang belum ada reply
        $notYetCount = $history
            ->where('direction', 'received')
            ->filter(fn ($g) => !$g->reply) // reply sudah eager loaded
            ->count();

        return view('gift-people.show', compact(
            'giftPerson', 'history', 'receivedCount', 'givenCount', 'notYetCount'
        ));
    }

    public function edit(GiftPerson $giftPerson)
    {
        return view('gift-people.edit', compact('giftPerson'));
    }

    public function update(Request $request, GiftPerson $giftPerson)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
        ]);

        $giftPerson->update($data);

        return redirect()->route('gift-people.index')
            ->with('status', 'Orang kado berhasil diupdate.');
    }

    public function destroy(GiftPerson $giftPerson)
    {
        $giftPerson->delete();

        return redirect()->route('gift-people.index')
            ->with('status', 'Orang kado berhasil dihapus.');
    }
}
