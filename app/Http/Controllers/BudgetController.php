<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\CarbonImmutable;
use App\Models\Budget;
use App\Models\ExpenseType;
use App\Services\BudgetAutoGenerator;

class BudgetController extends Controller
{
    /**
     * Form anggaran dinamis: field mengikuti isi expense_types.
     */
    public function index(Request $request, BudgetAutoGenerator $autoBudgets)
    {
        $autoBudgets->ensureCurrentMonth();
        $today = CarbonImmutable::now('Asia/Jakarta');
        $month = (int) ($request->get('month') ?: $today->month);
        $year  = (int) ($request->get('year')  ?: $today->year);
        $month = $month >= 1 && $month <= 12 ? $month : $today->month;
        $year = $year >= 2000 && $year <= 2100 ? $year : $today->year;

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
            ->where('year',  $year)
            ->whereNull('deleted_at');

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
    public function store(Request $request, BudgetAutoGenerator $autoBudgets)
    {
        $request->validate([
            'month'    => 'required|integer|min:1|max:12',
            'year'     => 'required|integer|min:2000|max:2100',
            'anggaran' => 'array',
            'mode' => 'array',
            'mode.*' => 'in:auto,manual',
        ]);

        $month  = (int) $request->input('month');
        $year   = (int) $request->input('year');
        $userId = Auth::id();

        // Id kategori yang valid
        $validIds = ExpenseType::pluck('id')->all();
        $input    = (array) $request->input('anggaran', []);
        $modes    = (array) $request->input('mode', []);
        $hasOwner = Schema::hasColumn('budgets', 'user_id');
        $hasSource = Schema::hasColumn('budgets', 'source');
        $existing = Budget::query()->where('year', $year)->where('month', $month)
            ->when($hasOwner, fn ($query) => $query->where('user_id', $userId))
            ->get()->keyBy('expense_type_id');

        $rows = [];
        $automaticIds = [];
        foreach (array_unique(array_merge(array_keys($input), array_keys($modes))) as $typeId) {
            $typeId = (int) $typeId;
            $rawValue = $input[$typeId] ?? null;
            if (!in_array($typeId, $validIds, true) || (! is_scalar($rawValue) && $rawValue !== null)) continue;

            $current = $existing->get($typeId);
            $mode = $modes[$typeId] ?? null;
            if ($mode === 'auto' || trim((string) $rawValue) === '') {
                if ($hasSource && (! $current || $current->source !== 'auto')) {
                    $automaticIds[] = (string) $typeId;
                }
                continue;
            }

            $amount = $this->parseRupiahToInt($rawValue);
            if ($current && $current->deleted_at === null && (int) round((float) $current->amount) === $amount
                && ($mode !== 'manual' || ! $hasSource || $current->source === 'manual')) continue;

            $row = [
                'year'            => $year,
                'month'           => $month,
                'expense_type_id' => $typeId,
                'amount'          => $amount,
                'deleted_at'      => null,
                'updated_at'      => now(),
                'created_at'      => now(),
            ];

            if ($hasOwner) {
                $row['user_id'] = $userId;
            }
            if ($hasSource) {
                $row['source'] = 'manual';
            }

            $rows[] = $row;
        }

        DB::transaction(function () use ($rows, $automaticIds, $hasSource, $hasOwner, $autoBudgets, $month, $year, $userId) {
            if (!empty($rows)) {
                $updates = ['amount', 'deleted_at', 'updated_at'];
                if ($hasSource) $updates[] = 'source';
                Budget::upsert($rows,
                    $hasOwner ? ['user_id', 'year', 'month', 'expense_type_id'] : ['year', 'month', 'expense_type_id'],
                    $updates
                );
            }

            $target = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');
            foreach ($automaticIds as $typeId) {
                $autoBudgets->restoreAutomatic($target, (string) $userId, $typeId);
            }
        });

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
