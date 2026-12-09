<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Invoice;
use App\Models\Purchase;
use Carbon\CarbonImmutable;

/** Monta os números do Painel para um mês. */
class DashboardService
{
    public function __construct(
        private BalanceService $balances,
        private InvoiceSummary $summary,
    ) {}

    public function forMonth(CarbonImmutable $month, int $upcomingMonths = 6): object
    {
        $card = Card::default();
        $people = $this->balances->byPerson($month)
            ->filter(fn ($b) => $b->receivable || $b->payable || $b->receivable_future || $b->payable_future)
            ->sortByDesc(fn ($b) => $b->net)->values();

        $invoice = Invoice::where('card_id', $card->id)->where('reference_month', $month)->first();

        $upcoming = collect(range(1, $upcomingMonths))->map(function (int $i) use ($card, $month) {
            $m = $month->addMonthsNoOverflow($i);
            $invoice = Invoice::where('card_id', $card->id)->where('reference_month', $m)->first();
            $t = $invoice ? $this->summary->totals($invoice) : null;

            return (object) [
                'month' => $m,
                'total' => $t->total ?? 0,
                'mine' => $t->mine ?? 0,
                'payable' => $t->payable ?? 0,
                'others' => $t->others ?? 0,
            ];
        });

        $totals = $invoice ? $this->summary->totals($invoice) : null;

        $receivable = (int) $people->sum('receivable');
        $payable = (int) $people->sum('payable');

        return (object) [
            'month' => $month,
            'people' => $people,
            'receivable' => $receivable,
            'payable' => $payable,
            'net' => $receivable - $payable,
            'receivable_future' => (int) $people->sum('receivable_future'),
            'payable_future' => (int) $people->sum('payable_future'),
            'invoice' => $totals,
            'budget' => app(BudgetService::class)->forMonth($month),
            'upcoming' => $upcoming,
            'reviewCount' => Purchase::where('needs_review', true)->count(),
        ];
    }
}
