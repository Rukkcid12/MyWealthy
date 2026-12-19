<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGiftRequest;
use App\Http\Requests\UpdateGiftRequest;
use App\Models\Gift;
use App\Models\GiftPerson;
use Illuminate\Http\Request;

class GiftController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'received'); // received | given
        $tab = in_array($tab, ['received', 'given'], true) ? $tab : 'received';

        // GLOBAL: tanpa filter user_id
        $base = Gift::query()->with(['person', 'reply', 'originalGift']);

        // filter orang
        if ($request->filled('person_id')) {
            $base->where('gift_person_id', $request->person_id);
        }

        // filter tipe
        if ($request->filled('gift_type')) {
            $base->where('gift_type', $request->gift_type);
        }

        // list sesuai tab
        $q = (clone $base)
            ->where('direction', $tab)
            ->latest('gift_date')
            ->latest('id');

        // filter status hanya untuk received
        // not_yet = belum dibalas, replied = sudah dibalas
        $status = $request->query('status'); // not_yet | replied
        if ($tab === 'received' && in_array($status, ['not_yet', 'replied'], true)) {
            if ($status === 'replied') {
                $q->whereHas('reply');
            } else {
                $q->whereDoesntHave('reply');
            }
        }

        $gifts = $q->paginate(15)->withQueryString();

        // dropdown filter (GLOBAL)
        $people = GiftPerson::orderBy('name')->get();

        // ringkasan cepat (GLOBAL)
        $receivedTotal = Gift::where('direction', 'received')->count();
        $receivedNotYet = Gift::where('direction', 'received')->whereDoesntHave('reply')->count();
        $receivedReplied = Gift::where('direction', 'received')->whereHas('reply')->count();

        return view('gifts.index', compact(
            'gifts',
            'people',
            'tab',
            'receivedTotal',
            'receivedNotYet',
            'receivedReplied'
        ));
    }

    public function create(Request $request)
    {
        $direction = $request->query('direction', 'received');
        $direction = in_array($direction, ['received', 'given'], true) ? $direction : 'received';

        // optional: preselect person from detail page
        $personId = $request->query('person_id');

        // GLOBAL
        $people = GiftPerson::orderBy('name')->get();

        return view('gifts.create', compact('people', 'direction', 'personId'));
    }

    public function store(StoreGiftRequest $request)
    {
        $data = $request->validated();

        // GLOBAL: cukup pastikan person ada
        GiftPerson::findOrFail($data['gift_person_id']);

        // Normalisasi nama field catatan (DB = note)
        if (array_key_exists('notes', $data) && !array_key_exists('note', $data)) {
            $data['note'] = $data['notes'];
        }
        unset($data['notes']);

        // Jika user_id nullable, boleh tidak diisi.
        // Tapi kalau mau tetap isi user_id untuk audit, boleh aktifkan:
        // $data['user_id'] = auth()->id();

        // Jangan pakai konsep lama related_gift_id
        $data['related_gift_id'] = null;

        Gift::create($data);

        return redirect()
            ->route('gifts.index', ['tab' => $data['direction']])
            ->with('status', 'Data kado berhasil disimpan.');
    }

    public function edit(Gift $gift)
    {
        // GLOBAL
        $people = GiftPerson::orderBy('name')->get();

        return view('gifts.edit', compact('gift', 'people'));
    }

    public function update(UpdateGiftRequest $request, Gift $gift)
    {
        $data = $request->validated();

        // GLOBAL: pastikan person ada
        GiftPerson::findOrFail($data['gift_person_id']);

        // Normalisasi catatan
        if (array_key_exists('notes', $data) && !array_key_exists('note', $data)) {
            $data['note'] = $data['notes'];
        }
        unset($data['notes']);

        // Jaga konsistensi relasi balasan:
        // - Jika gift RECEIVED: tidak boleh mengarah ke gift lain (reply_to_gift_id harus null)
        if (($data['direction'] ?? $gift->direction) === 'received') {
            $data['reply_to_gift_id'] = null;
        } else {
            // gift GIVEN: boleh jadi balasan, tapi kalau diisi harus target gift RECEIVED
            if (!empty($data['reply_to_gift_id'])) {
                Gift::where('direction', 'received')->findOrFail($data['reply_to_gift_id']);
            }
        }

        // Jangan pakai legacy related_gift_id
        $data['related_gift_id'] = null;

        $gift->update($data);

        return redirect()
            ->route('gifts.index', ['tab' => $gift->direction])
            ->with('status', 'Data kado berhasil diperbarui.');
    }

    public function destroy(Gift $gift)
    {
        $tab = $gift->direction;

        // Jika yang dihapus adalah RECEIVED dan punya balasan, boleh pilih:
        // A) biarkan reply berdiri sendiri (default)
        // B) ikut hapus reply juga
        // Aku pilih A agar aman.

        $gift->delete();

        return redirect()
            ->route('gifts.index', ['tab' => $tab])
            ->with('status', 'Data kado berhasil dihapus.');
    }

    /**
     * FORM BALAS: dari gift RECEIVED
     */
    public function replyForm(Gift $gift)
    {
        if ($gift->direction !== 'received') {
            abort(404);
        }

        // Kalau sudah punya balasan, arahkan ke edit balasan saja (opsional, tapi enak)
        if ($gift->reply()->exists()) {
            return redirect()
                ->route('gifts.edit', $gift->reply()->first()->id)
                ->with('status', 'Kado ini sudah dibalas. Silakan edit balasannya.');
        }

        $people = GiftPerson::orderBy('name')->get();

        return view('gifts.reply', compact('gift', 'people'));
    }

    /**
     * SIMPAN BALAS: buat gift GIVEN yang link ke gift RECEIVED via reply_to_gift_id
     */
    public function replyStore(Request $request, Gift $gift)
    {
        if ($gift->direction !== 'received') abort(404);
    
        if ($gift->reply()->exists()) {
            return redirect()
                ->route('gift-people.show', $gift->gift_person_id)
                ->with('status', 'Kado ini sudah dibalas sebelumnya.');
        }
    
        $data = $request->validate([
            'gift_person_id'  => ['nullable', 'exists:gift_people,id'],
            'gift_type'       => ['nullable', 'in:cash,item,service'],
            'gift_date'       => ['nullable', 'date'],
            'event'           => ['nullable', 'string', 'max:191'],
            'note'            => ['nullable', 'string'],
            'estimated_value' => ['nullable', 'integer', 'min:0'],
        ]);
    
        $personId = $data['gift_person_id'] ?? $gift->gift_person_id;
    
        Gift::create([
            'gift_person_id'   => $personId,
            'direction'        => 'given',
            'gift_type'        => $data['gift_type'] ?? null,
            'gift_date'        => $data['gift_date'] ?? now()->toDateString(),
            'event'            => $data['event'] ?? null,
            'note'             => $data['note'] ?? null,
            'estimated_value'  => $data['estimated_value'] ?? null,
            'reply_to_gift_id' => $gift->id, // ✅ LINK UTAMA
        ]);
    
        return redirect()
            ->route('gift-people.show', $personId)
            ->with('status', 'Kado balasan berhasil disimpan.');
    }
}
