<?php

namespace App\Http\Controllers;

use App\Models\ExpenseType;
use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Support\DataGrid;


class ExpenseTypeController extends Controller
{
    public function index(Request $request)
    {
        $expenseTypes = DataGrid::paginate(
            ExpenseType::query(),
            $request,
            ['name', 'description'],
            sorts: ['name' => fn ($query) => $query->orderBy('name')->orderBy('id')],
            defaultSort: 'name',
            gridColumns: [
                'name' => ['field' => 'name', 'type' => 'text'],
                'description' => ['field' => 'description', 'type' => 'text'],
            ],
        );

        return view('pengeluaran.jenis.index', compact('expenseTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // --- PERUBAHAN: Buat validasi unique ke seluruh tabel, bukan per user ---
            'name' => ['required', 'string', 'max:255', Rule::unique('expense_types', 'name')],
            'description' => ['nullable', 'string'],
        ]);

        // --- PERUBAHAN: Buat data secara langsung, tanpa melalui relasi user ---
        ExpenseType::create($validated);

        return redirect()->route('pengeluaran.jenis.index')
            ->with('status', 'Jenis pengeluaran berhasil ditambahkan.');
    }

    public function update(Request $request, ExpenseType $expenseType)
    {
        // --- PERUBAHAN: Hapus otorisasi berbasis user, karena data ini global ---
        // $this->authorize('update', $expenseType);

        $validated = $request->validate([
            // --- PERUBAHAN: Sesuaikan validasi unique untuk proses update ---
            'name' => ['required', 'string', 'max:255', Rule::unique('expense_types', 'name')->ignore($expenseType->id)],
            'description' => ['nullable', 'string'],
        ]);

        $expenseType->update($validated);

        return redirect()->route('pengeluaran.jenis.index')
            ->with('status', 'Jenis pengeluaran berhasil diperbarui.');
    }

    public function destroy(ExpenseType $expenseType)
    {
        // --- PERUBAHAN: Hapus otorisasi berbasis user ---
        // $this->authorize('delete', $expenseType);

        if ($expenseType->expenses()->count() > 0) {
            return back()->withErrors(['error' => 'Jenis pengeluaran tidak dapat dihapus karena sudah digunakan dalam transaksi.']);
        }

        $expenseType->delete();

        return redirect()->route('pengeluaran.jenis.index')
            ->with('status', 'Jenis pengeluaran berhasil dihapus.');
    }
}
