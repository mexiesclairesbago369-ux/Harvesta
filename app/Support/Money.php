<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    public static function format(int|float|string|null $amount): string
    {
        $symbol = (string) config('harvesta.currency_symbol', '₱');
        $value = round((float) ($amount ?? 0), 2, PHP_ROUND_HALF_UP);

        $formatted = $symbol.number_format(abs($value), 2);

        return $value < 0 ? "\u{2212}".$formatted : $formatted;
    }
}
