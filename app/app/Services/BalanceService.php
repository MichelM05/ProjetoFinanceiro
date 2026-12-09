<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Person;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saldos por pessoa. "Atual" = vence até o fim do mês de referência; "futuro" = parcelas de faturas seguintes.
 */
class BalanceService
{
    /**
     * @return Collection<int, object{person: Person, receivable: int, payable: int, net: int, receivable_future: int, payable_future: int}>
     */
    public function byPerson(?CarbonImmutable $month = null): Collection
    {
        $limit = ($month ?? CarbonImmutable::now())->endOfMonth()->toDateString();

        $rows = DB::table('debts')
            ->selectRaw('person_id, direction, (due_on <= ?) as is_current', [$limit])
            ->selectRaw('sum(amount - coalesce((select sum(s.amount) from settlements s where s.debt_id = debts.id), 0)) as open')
            ->groupBy('person_id', 'direction', 'is_current')
            ->get();

        $people = Person::others()->orderBy('name')->get();

        return $people->map(function (Person $person) use ($rows) {
            $get = fn (string $dir, bool $current) => (int) $rows
                ->where('person_id', $person->id)->where('direction', $dir)->where('is_current', $current)->sum('open');

            $receivable = $get(Debt::RECEIVABLE, true);
            $payable = $get(Debt::PAYABLE, true);

            return (object) [
                'person' => $person,
                'receivable' => $receivable,
                'payable' => $payable,
                'net' => $receivable - $payable,
                'receivable_future' => $get(Debt::RECEIVABLE, false),
                'payable_future' => $get(Debt::PAYABLE, false),
            ];
        });
    }
}
