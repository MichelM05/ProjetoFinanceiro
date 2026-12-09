<?php

namespace App\Support;

use InvalidArgumentException;

/** Valores são guardados em centavos (int). */
final class Money
{
    public static function format(int $cents, bool $symbol = true): string
    {
        $value = number_format(abs($cents) / 100, 2, ',', '.');

        return ($cents < 0 ? '-' : '').($symbol ? 'R$ ' : '').$value;
    }

    /**
     * Aceita "1.234,56", "1234,56", "1234.56", "R$ 1,234.56" (formato da planilha) etc.
     */
    public static function parse(string|int|float|null $value): int
    {
        if (is_int($value) || is_float($value)) {
            return (int) round($value * 100);
        }

        $clean = preg_replace('/[^\d.,-]/', '', (string) $value);
        if ($clean === '' || $clean === '-') {
            throw new InvalidArgumentException("Valor inválido: {$value}");
        }

        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            $decimal = $lastComma > $lastDot ? ',' : '.';
        } elseif ($lastComma !== false) {
            $decimal = ',';
        } elseif ($lastDot !== false) {
            // "1.234" = mil e duzentos; "12.5" / "12.50" = decimal
            $decimal = strlen($clean) - $lastDot - 1 === 3 ? null : '.';
        } else {
            $decimal = null;
        }

        $thousands = $decimal === ',' ? '.' : ',';
        $clean = str_replace($thousands, '', $clean);
        if ($decimal === null) {
            $clean = str_replace(['.', ','], '', $clean);
        } elseif ($decimal === ',') {
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            throw new InvalidArgumentException("Valor inválido: {$value}");
        }

        return (int) round(((float) $clean) * 100);
    }

    /**
     * Divide $total em $parts partes inteiras; os centavos que sobram vão para as primeiras partes.
     *
     * @return list<int>
     */
    public static function split(int $total, int $parts): array
    {
        if ($parts < 1) {
            throw new InvalidArgumentException('É preciso ao menos uma parte.');
        }

        $base = intdiv($total, $parts);
        $rest = $total - $base * $parts;

        return array_map(fn (int $i) => $base + ($i < $rest ? 1 : 0), range(0, $parts - 1));
    }
}
