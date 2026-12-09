<?php

use App\Support\Money;

if (! function_exists('brl')) {
    function brl(int|string|null $cents, bool $symbol = true): string
    {
        return Money::format((int) $cents, $symbol);
    }
}
