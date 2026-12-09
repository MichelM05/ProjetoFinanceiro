<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseShare;
use Illuminate\Support\Collection;

class InvoiceSummary
{
    /** @return Collection<int, InvoiceItem> itens com compra, divisão e dívidas carregadas */
    public function items(Invoice $invoice): Collection
    {
        return $invoice->items()
            ->with(['purchase.shares.person', 'purchase.fundingSource', 'debts' => fn ($q) => $q->withPaid()->with('person')])
            ->get()
            ->sortByDesc(fn (InvoiceItem $i) => [$i->purchase->purchase_date->format('Ymd'), $i->id])
            ->values();
    }

    /**
     * Uma linha por lançamento, no formato da planilha antiga.
     * type: minha | dividida (eu + outros) | outros (só outros) | devo (eu devo a alguém)
     * status: '' (minha) | pendente | parcial | recebido | a pagar | pago
     *
     * @return Collection<int, object>
     */
    public function rows(Invoice $invoice): Collection
    {
        return $this->items($invoice)->map(function (InvoiceItem $item) {
            $purchase = $item->purchase;
            $self = $purchase->shares->firstWhere('direction', PurchaseShare::SELF);
            $receivable = $item->debts->where('direction', Debt::RECEIVABLE)->sortBy(fn (Debt $d) => $d->person->name)->values();
            $payable = $item->debts->where('direction', Debt::PAYABLE)->values();

            $type = match (true) {
                $payable->isNotEmpty() => 'devo',
                $receivable->isNotEmpty() && $self !== null => 'dividida',
                $receivable->isNotEmpty() => 'outros',
                default => 'minha',
            };

            $debts = $type === 'devo' ? $payable : $receivable;
            $amount = (int) $debts->sum('amount');
            $paid = (int) $debts->sum(fn (Debt $d) => $d->paid());

            $status = match (true) {
                $type === 'minha' => '',
                $type === 'devo' => $paid >= $amount ? 'pago' : 'a pagar',
                $paid >= $amount => 'recebido',
                $paid > 0 => 'parcial',
                default => 'pendente',
            };

            $shareAmounts = $purchase->shares->pluck('amount');

            return (object) [
                'item' => $item,
                'purchase' => $purchase,
                'type' => $type,
                'debts' => $debts,
                'self' => $self ? (int) $self->amount : 0,
                'people_count' => $type === 'minha' ? 0 : $purchase->shares->count(),
                // Valor por pessoa só quando a divisão é igual (diferença de no máximo 1 centavo)
                'per_person' => $type !== 'minha' && $shareAmounts->max() - $shareAmounts->min() <= 1 ? (int) $shareAmounts->max() : null,
                'amount' => $amount,      // a receber (ou a pagar, se type = devo)
                'paid' => $paid,
                'remaining' => $amount - $paid,
                'status' => $status,
            ];
        });
    }

    public function totals(Invoice $invoice): object
    {
        $items = $this->items($invoice);
        $debts = $items->flatMap->debts;
        $shareSum = fn (string $direction) => $items->sum(
            fn (InvoiceItem $i) => $i->purchase->shares->where('direction', $direction)->sum('amount')
        );
        $receivable = $debts->where('direction', Debt::RECEIVABLE);

        return (object) [
            'total' => (int) $items->sum('amount'),
            'mine' => (int) ($items->sum('amount') - $debts->sum('amount')),
            'others' => (int) $receivable->sum('amount'),
            'received' => (int) $receivable->sum(fn (Debt $d) => $d->paid()),
            'pending' => (int) $receivable->sum(fn (Debt $d) => $d->remaining()),
            'payable' => (int) $shareSum(PurchaseShare::PAYABLE),
            'count' => $items->count(),
        ];
    }
}
