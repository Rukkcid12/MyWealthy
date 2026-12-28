<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;
use Illuminate\Http\Request;

final class DashboardPeriod
{
    private function __construct(
        public readonly string $mode,
        public readonly int $year,
        public readonly int $month,
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly ?string $error,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $mode = $request->query('mode', 'month');
        $mode = in_array($mode, ['month', 'year', 'custom'], true) ? $mode : 'month';
        $year = (int) $request->query('y', now()->year);
        $month = (int) $request->query('m', now()->month);
        $year = $year >= 2000 && $year <= 2100 ? $year : now()->year;
        $month = $month >= 1 && $month <= 12 ? $month : now()->month;
        $error = null;

        if ($mode === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = $start->copy()->endOfYear();
        } elseif ($mode === 'custom') {
            $start = self::date($request->query('from'));
            $end = self::date($request->query('to'));
            if (! $start || ! $end || $start->gt($end)) {
                $error = 'Rentang tanggal tidak valid. Data bulan ini ditampilkan.';
                $start = now()->startOfMonth();
                $end = now()->endOfMonth();
            }
        } else {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth();
        }

        return new self($mode, $year, $month, $start, $end, $error);
    }

    public function label(): string
    {
        return $this->start->locale('id')->translatedFormat('d M Y').' - '.$this->end->locale('id')->translatedFormat('d M Y');
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? Carbon::parse($value)->startOfDay() : null;
    }
}
