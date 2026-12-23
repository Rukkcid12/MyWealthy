<?php

namespace App\Http\Controllers;

use App\Models\Creditur;
use App\Support\DataGrid;
use Illuminate\Http\Request;

class CrediturController extends Controller
{
    public function index(Request $request)
    {
        $creditur = DataGrid::paginate(
            Creditur::query(),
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

        return view('creditur.index', compact('creditur'));
    }

    public function store(Request $request)
    {
        Creditur::create($this->validated($request));

        return back()->with('status', 'Kreditur berhasil ditambahkan.');
    }

    public function update(Request $request, Creditur $creditur)
    {
        $creditur->update($this->validated($request));

        return back()->with('status', 'Kreditur berhasil diperbarui.');
    }

    public function destroy(Creditur $creditur)
    {
        if ($creditur->payables()->exists()) {
            return back()->withErrors('Kreditur sudah dipakai pada transaksi utang dan tidak dapat dihapus.');
        }

        $creditur->delete();

        return back()->with('status', 'Kreditur berhasil dihapus.');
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
