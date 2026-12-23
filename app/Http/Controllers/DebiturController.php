<?php

namespace App\Http\Controllers;

use App\Models\Debitur;
use App\Support\DataGrid;
use Illuminate\Http\Request;

class DebiturController extends Controller
{
    public function index(Request $request)
    {
        $debitur = DataGrid::paginate(
            Debitur::query(),
            $request,
            ['name', 'email', 'phone', 'relation'],
            [],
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

        return view('debitur.index', compact('debitur'));
    }

    public function store(Request $request)
    {
        Debitur::create($this->validated($request));

        return back()->with('status', 'Debitur berhasil ditambahkan.');
    }

    public function update(Request $request, Debitur $debitur)
    {
        $debitur->update($this->validated($request));

        return back()->with('status', 'Debitur berhasil diperbarui.');
    }

    public function destroy(Debitur $debitur)
    {
        if ($debitur->receivables()->exists()) {
            return back()->withErrors('Debitur sudah dipakai pada transaksi piutang dan tidak dapat dihapus.');
        }

        $debitur->delete();

        return back()->with('status', 'Debitur berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'relation' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
