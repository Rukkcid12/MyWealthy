<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\Budget;
use App\Models\ExpenseType;

class BudgetController extends Controller
{
    /**
     * Form anggaran dinamis: field mengikuti isi expense_types.
     */
    public function index(Request $request)
    {
        $month = (int) ($request->get('month') ?: now()->month);
        $year  = (int) ($request->get('year')  ?: now()->year);
        $month = $month >= 1 && $month <= 12 ? $month : now()->month;
        $year = $year >= 2000 && $year <= 2100 ? $year : now()->year;

        // Deteksi kolom label yang tersedia di expense_types
        $labelColumn = null;
        if (Schema::hasColumn('expense_types', 'nama')) {
            $labelColumn = 'nama';
        } elseif (Schema::hasColumn('expense_types', 'name')) {
            $labelColumn = 'name';
        } elseif (Schema::hasColumn('expense_types', 'title')) {
            $labelColumn = 'title';
        }

        // Ambil master kategori
        $categoriesQuery = ExpenseType::query();
        if ($labelColumn) {
            $categoriesQuery->orderBy($labelColumn);
        }
        $categories = $categoriesQuery->get(); // minimal: id + (nama/name/title)

        // Ambil budget existing utk periode & user (jika ada kolom user_id)
        $q = Budget::query()
            ->where('month', $month)
            ->where('year',  $year);

        if (Schema::hasColumn('budgets', 'user_id')) {
            $q->where('user_id', Auth::id());
        }

        // Key: expense_type_id agar gampang lookup di Blade
        $existing = $q->get()->keyBy('expense_type_id');

        return view('anggaran.index', [
            'month'       => $month,
            'year'        => $year,
            'categories'  => $categories,
            'existing'    => $existing,
            'labelColumn' => $labelColumn, // dipakai di Blade untuk tampilkan nama kategori
        ]);
    }

    /**
     * Simpan/update anggaran.
     * Request: month, year, anggaran[expense_type_id] = "900.000"
     */
    public function store(Request $request)
    {
        $request->validate([
            'month'    => 'required|integer|min:1|max:12',
            'year'     => 'required|integer|min:2000|max:2100',
            'anggaran' => 'array',
        ]);

        $month  = (int) $request->input('month');
        $year   = (int) $request->input('year');
        $userId = Auth::id();

        // Id kategori yang valid
        $validIds = ExpenseType::pluck('id')->all();
        $input    = (array) $request->input('anggaran', []);

        $rows = [];
        foreach ($input as $typeId => $rawValue) {
            $typeId = (int) $typeId;
            if (!in_array($typeId, $validIds, true)) continue;

            $amount = $this->parseRupiahToInt($rawValue);

            $row = [
                'year'            => $year,
                'month'           => $month,
                'expense_type_id' => $typeId,
                'amount'          => $amount,
                'deleted_at'      => null,
                'updated_at'      => now(),
                'created_at'      => now(),
            ];

            if (Schema::hasColumn('budgets', 'user_id')) {
                $row['user_id'] = $userId;
            }

            $rows[] = $row;
        }

        if (!empty($rows)) {
            if (Schema::hasColumn('budgets', 'user_id')) {
                Budget::upsert(
                    $rows,
                    ['user_id', 'year', 'month', 'expense_type_id'],
                    ['amount', 'deleted_at', 'updated_at']
                );
            } else {
                Budget::upsert(
                    $rows,
                    ['year', 'month', 'expense_type_id'],
                    ['amount', 'deleted_at', 'updated_at']
                );
            }
        }

        return back()->with('success', 'Anggaran berhasil disimpan.');
    }

    /**
     * "10.500.000" / "10,500,000" / "10500000" -> 10500000
     */
    private function parseRupiahToInt($value): int
    {
        if ($value === null) return 0;
        $digits = preg_replace('/[^\d]/', '', (string) $value);
        return $digits === '' ? 0 : (int) $digits;
    }
}
