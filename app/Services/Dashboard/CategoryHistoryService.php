<?php

namespace App\Services\Dashboard;

use App\Models\ExpenseType;
use App\Models\IncomeType;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class CategoryHistoryService
{
    public static function build(Request $request, Builder $expenses, Builder $incomes): array
    {
        $period = $request->query('history_period', 'month');
        $period = in_array($period, ['month', 'year', 'custom'], true) ? $period : 'month';
        $year = (int) $request->query('history_year', now()->year);
        $month = (int) $request->query('history_month', now()->month);
        $year = $year >= 2000 && $year <= 2100 ? $year : now()->year;
        $month = $month >= 1 && $month <= 12 ? $month : now()->month;
        $error = null;

        if ($period === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = $start->copy()->endOfYear();
        } elseif ($period === 'custom') {
            $start = self::date($request->query('history_from'));
            $end = self::date($request->query('history_to'));
            if (! $start || ! $end || $start->gt($end)) {
                $error = 'Rentang tanggal tidak valid. Data bulan ini ditampilkan.';
                $start = now()->startOfMonth();
                $end = now()->endOfMonth();
            }
        } else {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth();
        }

        $expenseTypes = ExpenseType::query()->orderBy('name')->get(['id', 'name']);
        $incomeTypes = IncomeType::query()->orderBy('name')->get(['id', 'name']);
        $selectedExpenseTypes = self::selected($request->query('expense_types', []), $expenseTypes->pluck('id')->all());
        $selectedIncomeTypes = self::selected($request->query('income_types', []), $incomeTypes->pluck('id')->all());
        $defaultInterval = $period === 'year' ? 'month' : 'day';
        $expenseInterval = self::interval($request->query('expense_interval'), $defaultInterval);
        $incomeInterval = self::interval($request->query('income_interval'), $defaultInterval);

        return [
            'historyPeriod' => $period,
            'historyYear' => $year,
            'historyMonth' => $month,
            'historyFrom' => $start->toDateString(),
            'historyTo' => $end->toDateString(),
            'historyRangeLabel' => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y'),
            'historyError' => $error,
            'historyExpenseTypes' => $expenseTypes,
            'historyIncomeTypes' => $incomeTypes,
            'selectedExpenseTypes' => $selectedExpenseTypes,
            'selectedIncomeTypes' => $selectedIncomeTypes,
            'expenseInterval' => $expenseInterval,
            'incomeInterval' => $incomeInterval,
            'historyExpenseTrend' => self::trend($expenses, 'expense_type_id', $expenseTypes, $selectedExpenseTypes, $expenseInterval, $start, $end),
            'historyIncomeTrend' => self::trend($incomes, 'income_type_id', $incomeTypes, $selectedIncomeTypes, $incomeInterval, $start, $end),
        ];
    }

    private static function trend(Builder $query, string $typeColumn, $types, array $selected, string $interval, Carbon $start, Carbon $end): array
    {
        $dates = [];
        if ($interval === 'day') {
            foreach (CarbonPeriod::create($start, $end) as $date) {
                $dates[$date->toDateString()] = $date->translatedFormat('d M');
            }
        } elseif ($interval === 'month') {
            for ($date = $start->copy()->startOfMonth(); $date->lte($end); $date->addMonth()) {
                $dates[$date->format('Y-m')] = $date->translatedFormat('M Y');
            }
        } else {
            for ($year = $start->year; $year <= $end->year; $year++) {
                $dates[(string) $year] = (string) $year;
            }
        }

        $rows = (clone $query)->selectRaw("DATE(transaction_date) AS date_key, {$typeColumn} AS type_id, SUM(amount) AS total")
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($selected !== [], fn ($q) => $q->whereIn($typeColumn, $selected))
            ->groupBy('date_key', $typeColumn)
            ->get();

        $names = $types->mapWithKeys(fn ($type) => [(string) $type->id => $type->name])->all();
        $amounts = [];
        foreach ($rows as $row) {
            $typeId = $row->type_id === null ? 'unknown' : (string) $row->type_id;
            $date = Carbon::parse($row->date_key);
            $bucket = match ($interval) {
                'day' => $date->toDateString(),
                'month' => $date->format('Y-m'),
                default => (string) $date->year,
            };
            $amounts[$typeId][$bucket] = ($amounts[$typeId][$bucket] ?? 0) + (float) $row->total;
            $names[$typeId] ??= $typeId === 'unknown' ? 'Tanpa jenis' : "Jenis #{$typeId}";
        }

        $visible = $selected !== [] ? array_map('strval', $selected) : array_keys($amounts);
        $series = [];
        foreach ($visible as $typeId) {
            $series[] = [
                'id' => $typeId,
                'name' => $names[$typeId] ?? "Jenis #{$typeId}",
                'values' => array_map(fn ($bucket) => round($amounts[$typeId][$bucket] ?? 0, 2), array_keys($dates)),
            ];
        }
        usort($series, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return ['labels' => array_values($dates), 'series' => $series];
    }

    private static function selected(mixed $input, array $validIds): array
    {
        if (! is_array($input)) {
            return [];
        }
        $valid = array_map('intval', $validIds);

        return array_values(array_unique(array_filter(array_map(
            fn ($value) => is_scalar($value) && ctype_digit((string) $value) ? (int) $value : null,
            $input,
        ), fn ($value) => $value !== null && in_array($value, $valid, true))));
    }

    private static function interval(mixed $value, string $fallback): string
    {
        return in_array($value, ['day', 'month', 'year'], true) ? $value : $fallback;
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? Carbon::parse($value) : null;
    }
}
