<?php

namespace App\Services;

use App\Models\Person;
use App\Models\PurchaseShare;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/** Divide o valor de uma parcela entre as pessoas. */
class ShareCalculator
{
    /**
     * Quem tem valor fixo recebe esse valor; o restante é dividido igualmente entre os demais.
     * "Eu" fica por último, para que os centavos de arredondamento fiquem com os outros.
     *
     * @param  list<int>  $ids
     * @param  array<int, int>  $fixed  person_id => centavos
     * @return list<array{person_id:int, direction:string, amount:int}>
     */
    public function split(int $amount, array $ids, array $fixed, Person $me): array
    {
        $ids = array_values(array_unique($ids));
        usort($ids, fn ($a, $b) => ($a === $me->id) <=> ($b === $me->id));
        $fixed = array_intersect_key($fixed, array_flip($ids));

        $rest = $amount - array_sum($fixed);
        $free = array_values(array_diff($ids, array_keys($fixed)));

        if ($rest < 0 || ($free === [] && $rest !== 0)) {
            throw ValidationException::withMessages([
                'participants' => 'Os valores personalizados somam '.Money::format(array_sum($fixed)).', mas a parcela vale '.Money::format($amount).'.',
            ]);
        }

        $parts = $free ? array_combine($free, Money::split($rest, count($free))) : [];

        return array_map(fn ($id) => [
            'person_id' => $id,
            'direction' => $id === $me->id ? PurchaseShare::SELF : PurchaseShare::RECEIVABLE,
            'amount' => $fixed[$id] ?? $parts[$id],
        ], $ids);
    }
}
