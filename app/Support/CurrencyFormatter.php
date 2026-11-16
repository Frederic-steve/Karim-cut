<?php

namespace App\Support;

final class CurrencyFormatter
{
    public static function format(int|float|string|null $amount): string
    {
        $decimals = (int) config('app.currency.decimals', 0);
        $symbol = (string) config('app.currency.symbol', 'FCFA');

        return number_format((float) ($amount ?? 0), $decimals, ',', ' ') . ' ' . $symbol;
    }
}
