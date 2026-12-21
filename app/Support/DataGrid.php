<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class DataGrid
{
    /**
     * Apply a reusable, allowlisted table query. Search fields may use relation.column.
     * Filter callbacks receive the builder and the non-empty query-string value.
     */
    public static function paginate(
        Builder $query,
        Request $request,
        array $searchable = [],
        array $filters = [],
        array $sorts = [],
        string $defaultSort = '',
        int $defaultPerPage = 50,
        array $gridColumns = [],
    ): LengthAwarePaginator {
        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 100) : '';

        if ($search !== '' && $searchable !== []) {
            $query->where(function (Builder $group) use ($search, $searchable) {
                foreach ($searchable as $field) {
                    if (str_contains($field, '.')) {
                        [$relation, $column] = explode('.', $field, 2);
                        $group->orWhereHas($relation, fn (Builder $related) => self::whereText($related, $column, 'like', "%{$search}%"));
                    } else {
                        $group->orWhere(fn (Builder $text) => self::whereText($text, $field, 'like', "%{$search}%"));
                    }
                }
            });
        }

        foreach ($filters as $name => $apply) {
            $value = $request->query($name);
            if (is_scalar($value) && (string) $value !== '') {
                $apply($query, (string) $value);
            }
        }

        self::applyColumnFilters($query, $request, $gridColumns);

        $rawSort = $request->query('sort', $defaultSort);
        $sort = is_string($rawSort) ? $rawSort : $defaultSort;
        if (isset($sorts[$sort])) {
            $sorts[$sort]($query);
        } elseif (isset($sorts[$defaultSort])) {
            $sorts[$defaultSort]($query);
        }

        $rawPerPage = $request->query('per_page', $defaultPerPage);
        $requestedPerPage = is_scalar($rawPerPage) ? (int) $rawPerPage : $defaultPerPage;
        $perPage = in_array($requestedPerPage, [10, 25, 50], true) ? $requestedPerPage : $defaultPerPage;

        return $query->paginate($perPage)->withQueryString();
    }

    private static function applyColumnFilters(Builder $query, Request $request, array $columns): void
    {
        $raw = $request->query('grid_filters');
        if ($columns === [] || !is_string($raw) || strlen($raw) > 4096) return;

        $payload = json_decode($raw, true);
        if (!is_array($payload) || !is_array($payload['filters'] ?? null)) return;

        $conditions = [];
        foreach (array_slice($payload['filters'], 0, 8) as $item) {
            if (!is_array($item)) continue;
            $key = $item['field'] ?? null;
            $operator = $item['operator'] ?? null;
            $value = $item['value'] ?? '';
            if (!is_string($key) || !isset($columns[$key]) || !is_string($operator) || !is_scalar($value)) continue;

            $type = $columns[$key]['type'] ?? 'text';
            $allowed = ['eq', 'neq', 'blank', 'not_blank'];
            if ($type === 'text') $allowed = array_merge($allowed, ['starts', 'contains', 'not_contains']);
            if (in_array($type, ['number', 'date'], true)) $allowed = array_merge($allowed, ['lt', 'gt', 'lte', 'gte']);
            if (!in_array($operator, $allowed, true)) continue;

            $value = mb_substr(trim((string) $value), 0, 100);
            if (!in_array($operator, ['blank', 'not_blank'], true) && $value === '') continue;
            if ($type === 'number' && !in_array($operator, ['blank', 'not_blank'], true) && !is_numeric($value)) continue;
            if ($type === 'date' && !in_array($operator, ['blank', 'not_blank'], true)) {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) continue;
            }

            $conditions[] = [$columns[$key]['field'], $type, $operator, $value];
        }

        if ($conditions === []) return;
        $any = ($payload['mode'] ?? 'all') === 'any';
        $query->where(function (Builder $group) use ($conditions, $any) {
            foreach ($conditions as [$field, $type, $operator, $value]) {
                $method = $any ? 'orWhere' : 'where';
                $group->{$method}(function (Builder $condition) use ($field, $type, $operator, $value) {
                    if (str_contains($field, '.')) {
                        [$relation, $column] = explode('.', $field, 2);
                        if ($operator === 'blank') {
                            $condition->whereDoesntHave($relation)->orWhereHas($relation, fn (Builder $related) => self::applyOperator($related, $column, $type, $operator, $value));
                        } else {
                            $condition->whereHas($relation, fn (Builder $related) => self::applyOperator($related, $column, $type, $operator, $value));
                        }
                    } else {
                        self::applyOperator($condition, $field, $type, $operator, $value);
                    }
                });
            }
        });
    }

    private static function applyOperator(Builder $query, string $field, string $type, string $operator, string $value): void
    {
        if ($operator === 'blank') {
            $query->where(function (Builder $group) use ($field, $type) {
                $group->whereNull($field);
                if ($type === 'text') $group->orWhere($field, '');
            });
            return;
        }
        if ($operator === 'not_blank') {
            $query->whereNotNull($field);
            if ($type === 'text') $query->where($field, '!=', '');
            return;
        }

        $operators = [
            'eq' => '=', 'neq' => '!=', 'lt' => '<', 'gt' => '>',
            'lte' => '<=', 'gte' => '>=',
            'starts' => 'like', 'contains' => 'like', 'not_contains' => 'not like',
        ];
        if ($operator === 'starts') $value .= '%';
        if (in_array($operator, ['contains', 'not_contains'], true)) $value = "%{$value}%";
        if ($type === 'text') {
            self::whereText($query, $field, $operators[$operator], $value);
        } else {
            $query->where($field, $operators[$operator], $value);
        }
    }

    private static function whereText(Builder $query, string $field, string $operator, string $value): void
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($field);
        $query->whereRaw("LOWER({$wrapped}) {$operator} ?", [mb_strtolower($value)]);
    }
}
