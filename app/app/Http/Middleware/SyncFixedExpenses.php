<?php

namespace App\Http\Middleware;

use App\Services\PurchaseService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;

/**
 * Antes de mostrar qualquer página, lança os gastos fixos até 6 meses à frente
 * (o mesmo horizonte das "Próximas faturas" do painel) ou até o mês aberto, se for mais longe.
 */
class SyncFixedExpenses
{
    public function __construct(private PurchaseService $purchases) {}

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')) {
            $until = CarbonImmutable::now()->startOfMonth()->addMonthsNoOverflow(6);
            $month = $request->route('month') ?? $request->query('mes');
            if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
                $viewed = CarbonImmutable::createFromFormat('!Y-m', $month)->addMonthsNoOverflow(6);
                $until = $viewed->gt($until) && $viewed->lt($until->addYears(5)) ? $viewed : $until;
            }
            $this->purchases->syncFixed($until);
        }

        return $next($request);
    }
}
