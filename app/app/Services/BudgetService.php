<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Debt;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\CarbonImmutable;

/**
 * Para onde foi o salário (regra 50/30/20):
 *  - "meu custo" de cada lançamento = valor da parcela menos o que os outros me devem nela
 *    (inclui o que eu devo a outros, que também sai do meu bolso);
 *  - Essencial (meta até 50%), Estilo de vida (até 30%), Investido (pelo menos 20%).
 * Referência extra: parcelas já compradas para o próximo mês (até 30% da renda).
 */
class BudgetService
{
    public const LIMITS = ['essential' => 50, 'lifestyle' => 30, 'invested' => 20, 'committed' => 30];

    public function __construct(private InvoiceSummary $summary, private InvestmentService $investments) {}

    public function forMonth(CarbonImmutable $month): object
    {
        $month = $month->startOfMonth();
        $incomes = Income::forMonth($month)->orderByDesc('amount')->get();
        $income = (int) $incomes->sum('amount');

        $byKind = ['essential' => 0, 'lifestyle' => 0, null => 0];
        foreach ($this->items($month) as $item) {
            $byKind[$item->purchase->kind ?? null] += $this->myCost($item);
        }
        $spent = array_sum($byKind);
        $invested = $this->investments->netForMonth($month);
        $left = $income - $spent - max(0, $invested);

        $next = $month->addMonthNoOverflow();
        $committed = (int) $this->items($next)->filter(fn ($i) => $i->purchase->installments_total > 1 && ! $i->purchase->is_fixed)
            ->sum(fn ($i) => $this->myCost($i));

        $pct = fn (int $v) => $income > 0 ? $v / $income * 100 : null;

        return (object) [
            'month' => $month,
            'incomes' => $incomes,
            'income' => $income,
            'essential' => $byKind['essential'],
            'lifestyle' => $byKind['lifestyle'],
            'unclassified' => $byKind[null],
            'spent' => $spent,
            'invested' => $invested,
            'left' => $left,
            'next' => $next,
            'committed' => $committed,
            'pct' => (object) [
                'essential' => $pct($byKind['essential']),
                'lifestyle' => $pct($byKind['lifestyle']),
                'unclassified' => $pct($byKind[null]),
                'spent' => $pct($spent),
                'invested' => $pct($invested),
                'left' => $pct($left),
                'committed' => $pct($committed),
            ],
        ];
    }

    private function items(CarbonImmutable $month)
    {
        $invoice = Invoice::where('card_id', Card::default()->id)->where('reference_month', $month)->first();

        return $invoice ? $this->summary->items($invoice) : collect();
    }

    private function myCost(InvoiceItem $item): int
    {
        return (int) $item->amount - (int) $item->debts->where('direction', Debt::RECEIVABLE)->sum('amount');
    }
}
