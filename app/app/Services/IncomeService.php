<?php

namespace App\Services;

use App\Models\Income;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Renda mensal. Mudanças em renda recorrente valem "a partir de" um mês, sem alterar o passado. */
class IncomeService
{
    /**
     * @param  array{description:string, amount:int, start_month:CarbonImmutable, recurring:bool, end_month:?CarbonImmutable, notes:?string}  $data
     */
    public function create(array $data): Income
    {
        $this->validate($data);

        return Income::create($data);
    }

    /**
     * Atualiza. Se for recorrente e $from for depois do início, o registro antigo termina no mês anterior
     * e um novo começa em $from (ex.: aumento de salário a partir de março).
     */
    public function update(Income $income, array $data, ?CarbonImmutable $from = null): Income
    {
        $this->validate($data);

        return DB::transaction(function () use ($income, $data, $from) {
            if ($income->recurring && $data['recurring'] && $from && $from->gt($income->start_month)) {
                $income->update(['end_month' => $from->subMonthNoOverflow()]);

                return Income::create([...$data, 'start_month' => $from]);
            }
            $income->update($data);

            return $income;
        });
    }

    /** Recorrente começando antes de $from: para de valer a partir de $from. Senão, apaga. */
    public function stop(Income $income, ?CarbonImmutable $from = null): void
    {
        if ($income->recurring && $from && $from->gt($income->start_month)) {
            $income->update(['end_month' => $from->subMonthNoOverflow()]);

            return;
        }
        $income->delete();
    }

    private function validate(array $data): void
    {
        if ($data['amount'] <= 0) {
            throw ValidationException::withMessages(['amount' => 'O valor precisa ser maior que zero.']);
        }
        if ($data['end_month'] && $data['end_month']->lt($data['start_month'])) {
            throw ValidationException::withMessages(['end_month' => 'O último mês não pode ser antes do primeiro.']);
        }
    }
}
