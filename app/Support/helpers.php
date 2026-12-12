<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money($amount): string
    {
        $symbol = Setting::get('currency_symbol', 'Rs.');

        return $symbol.' '.number_format((float) $amount, 0);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('rx_power')) {
    /** Lens power with its sign: 1.25 → "+1.25", -2 → "-2.00", "pl" → "0.00". Non-numbers are returned unchanged. */
    function rx_power($value): string
    {
        if ($value === null || $value === '') return '—';
        $v = str_replace([' ', ','], ['', '.'], (string) $value);
        if (in_array(strtolower($v), ['pl', 'plano'], true)) $v = '0';
        if (! is_numeric($v)) return (string) $value;
        $n = round((float) $v * 4) / 4;
        return $n == 0 ? '0.00' : ($n > 0 ? '+' : '-').number_format(abs($n), 2);
    }
}
