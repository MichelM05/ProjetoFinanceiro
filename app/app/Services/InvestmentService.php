<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\InvestmentMovement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class InvestmentService
{
    /** Aportes menos resgates no mês (entra nos 20% da regra 50/30/20). */
    public function netForMonth(CarbonImmutable $month): int
    {
        return (int) InvestmentMovement::whereBetween('moved_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->get()->sum(fn ($m) => $m->direction === InvestmentMovement::DEPOSIT ? $m->amount : -$m->amount);
    }

    /** Aporte líquido de cada um dos últimos $n meses até $month (para o gráfico). */
    public function lastMonths(CarbonImmutable $month, int $n = 6): Collection
    {
        return collect(range($n - 1, 0))->map(function (int $i) use ($month) {
            $m = $month->startOfMonth()->subMonthsNoOverflow($i);

            return (object) ['month' => $m, 'net' => $this->netForMonth($m)];
        });
    }

    /** @return object{investments: Collection, balance: int, invested: int, gain: int} */
    public function overview(): object
    {
        $investments = Investment::with(['movements' => fn ($q) => $q->orderByDesc('moved_on')->orderByDesc('id')])->orderBy('name')->get();
        $balance = (int) $investments->sum(fn (Investment $i) => $i->balance());
        $invested = (int) $investments->sum(fn (Investment $i) => $i->invested());

        return (object) [
            'investments' => $investments,
            'balance' => $balance,
            'invested' => $invested,
            // Só faz sentido quando o saldo atual foi informado em algum investimento
            'gain' => $investments->contains(fn ($i) => $i->current_balance !== null) ? $balance - $invested : null,
        ];
    }
}
