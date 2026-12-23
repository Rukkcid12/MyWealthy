<?php

namespace App\Support;

final class DebtAmount
{
    /** Accept plain decimals from the current form and grouped Indonesian values from older forms. */
    public static function parse(string $input): ?float
    {
        $value = trim($input);
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            $amount = (float) $value;
        } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $value)) {
            $amount = (float) str_replace(',', '.', str_replace('.', '', $value));
        } elseif (preg_match('/^\d+(?:,\d{1,2})?$/', $value)) {
            $amount = (float) str_replace(',', '.', $value);
        } else {
            return null;
        }

        return is_finite($amount) && $amount > 0 && $amount <= 9999999999999.99
            ? round($amount, 2) : null;
    }
}
