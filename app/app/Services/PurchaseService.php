<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Invoice;
use App\Models\Person;
use App\Models\Purchase;
use App\Models\PurchaseShare;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cria/edita compras no cartão, gerando as parcelas nas faturas e as dívidas de cada pessoa.
 *
 * Dados esperados:
 *  card (Card), description, purchase_date (CarbonImmutable), installment_amount (centavos),
 *  installments_total, first_installment, invoice_month (CarbonImmutable: fatura da first_installment),
 *  category_id?, funding_source_id?, notes?, needs_review?, import_key?,
 *  shares: list<array{person_id:int, direction:string, amount:int}> (vazio = compra só minha)
 */
class PurchaseService
{
    public function create(array $data): Purchase
    {
        $this->validate($data);

        return DB::transaction(function () use ($data) {
            $purchase = Purchase::create($this->attributes($data));
            $this->generate($purchase, $data);

            return $purchase;
        });
    }

    public function update(Purchase $purchase, array $data): Purchase
    {
        $this->validate($data);

        return DB::transaction(function () use ($purchase, $data) {
            if ($this->financialChange($purchase, $data)) {
                if ($purchase->hasSettlements()) {
                    throw ValidationException::withMessages([
                        'installment_amount' => 'Esta compra já tem pagamentos registrados. Desfaça os pagamentos antes de mudar valores, parcelas ou divisão.',
                    ]);
                }
                $purchase->items()->delete();
                $purchase->shares()->delete();
                $purchase->update($this->attributes($data));
                $this->generate($purchase, $data);
            } else {
                $purchase->update($this->attributes($data));
                foreach ($purchase->items()->with('debts')->get() as $item) {
                    $item->setRelation('purchase', $purchase);
                    foreach ($item->debts as $debt) {
                        $debt->update(['description' => $this->debtDescription($purchase, $item->installment_number, $debt->due_on)]);
                    }
                }
                $this->trimFixed($purchase);
            }

            return $purchase->refresh();
        });
    }

    public function delete(Purchase $purchase): void
    {
        if ($purchase->hasSettlements()) {
            throw ValidationException::withMessages([
                'purchase' => 'Esta compra já tem pagamentos registrados. Desfaça os pagamentos antes de excluí-la.',
            ]);
        }
        $purchase->delete();
    }

    /** Fatura onde caiu a primeira parcela registrada. */
    public function firstInvoiceMonth(Purchase $purchase): CarbonImmutable
    {
        return $purchase->items()->where('installment_number', $purchase->first_installment)
            ->with('invoice')->first()->invoice->reference_month;
    }

    private function generate(Purchase $purchase, array $data): void
    {
        $shares = $data['shares'] ?: [[
            'person_id' => Person::me()->id,
            'direction' => PurchaseShare::SELF,
            'amount' => $data['installment_amount'],
        ]];

        foreach ($shares as $share) {
            $purchase->shares()->create($share);
        }

        $firstMonth = $data['invoice_month']->startOfMonth();
        // Gasto fixo: só a primeira fatura agora; as próximas são criadas por syncFixed()
        $last = $purchase->is_fixed ? $purchase->first_installment : $purchase->installments_total;

        for ($n = $purchase->first_installment; $n <= $last; $n++) {
            $this->createItem($purchase, $shares, $n, $firstMonth->addMonthsNoOverflow($n - $purchase->first_installment));
        }
    }

    /** Cria a parcela $n na fatura do mês, com uma dívida por pessoa que não seja eu. */
    private function createItem(Purchase $purchase, iterable $shares, int $n, CarbonImmutable $month): void
    {
        $item = Invoice::for($purchase->card, $month)->items()->create([
            'purchase_id' => $purchase->id,
            'installment_number' => $n,
            'amount' => $purchase->installment_amount,
        ]);

        foreach ($shares as $share) {
            if ($share['direction'] === PurchaseShare::SELF || (int) $share['amount'] === 0) {
                continue;
            }
            $item->debts()->create([
                'person_id' => $share['person_id'],
                'direction' => $share['direction'],
                'amount' => $share['amount'],
                'description' => $this->debtDescription($purchase, $n, $month),
                'occurred_on' => $n === $purchase->first_installment ? $purchase->purchase_date : $month,
                'due_on' => $month,
            ]);
        }
    }

    /**
     * Garante que cada gasto fixo tenha lançamento em todas as faturas até $until
     * (respeitando a última fatura, se houver). Seguro de chamar várias vezes.
     */
    public function syncFixed(CarbonImmutable $until): void
    {
        $until = $until->startOfMonth();
        Purchase::where('is_fixed', true)->with(['card', 'shares'])->get()->each(function (Purchase $purchase) use ($until) {
            $end = $purchase->fixed_until && $purchase->fixed_until->lt($until) ? $purchase->fixed_until : $until;
            $last = $purchase->items()->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
                ->orderByDesc('installment_number')->first(['installment_number', 'invoices.reference_month']);
            if (! $last) {
                return;
            }
            $n = $last->installment_number;
            $month = CarbonImmutable::parse($last->reference_month)->startOfMonth();
            $shares = $purchase->shares->map(fn ($s) => $s->only(['person_id', 'direction', 'amount']));

            DB::transaction(function () use ($purchase, $shares, &$n, &$month, $end) {
                while (($month = $month->addMonthNoOverflow())->lte($end)) {
                    $this->createItem($purchase, $shares, ++$n, $month);
                }
            });
        });
    }

    /** Ao definir a última fatura de um gasto fixo, apaga os lançamentos depois dela. */
    private function trimFixed(Purchase $purchase): void
    {
        if (! $purchase->is_fixed || ! $purchase->fixed_until) {
            return;
        }
        $after = $purchase->items()->whereHas('invoice', fn ($q) => $q->where('reference_month', '>', $purchase->fixed_until->toDateString()));
        if ((clone $after)->whereHas('debts.settlements')->exists()) {
            throw ValidationException::withMessages([
                'fixed_until' => 'Há pagamentos registrados depois dessa fatura. Desfaça-os ou escolha uma fatura mais nova.',
            ]);
        }
        $after->delete();
    }

    private function debtDescription(Purchase $purchase, int $n, ?CarbonImmutable $month = null): string
    {
        if ($purchase->is_fixed && $month) {
            return "{$purchase->description} ({$month->format('m/Y')})";
        }

        return $purchase->installments_total > 1
            ? "{$purchase->description} ({$n}/{$purchase->installments_total})"
            : $purchase->description;
    }

    private function attributes(array $data): array
    {
        return [
            'card_id' => $data['card']->id,
            'description' => $data['description'],
            'purchase_date' => $data['purchase_date'],
            'installment_amount' => $data['installment_amount'],
            'installments_total' => $data['installments_total'],
            'first_installment' => $data['first_installment'],
            'is_fixed' => $data['is_fixed'] ?? false,
            'kind' => $data['kind'] ?? null,
            'fixed_until' => ($data['is_fixed'] ?? false) ? ($data['fixed_until'] ?? null) : null,
            'category_id' => $data['category_id'] ?? null,
            'funding_source_id' => $data['funding_source_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'needs_review' => $data['needs_review'] ?? false,
            'review_note' => ($data['needs_review'] ?? false) ? ($data['review_note'] ?? null) : null,
            'import_key' => $data['import_key'] ?? null,
        ];
    }

    private function financialChange(Purchase $purchase, array $data): bool
    {
        $current = $purchase->shares()->orderBy('id')->get(['person_id', 'direction', 'amount'])
            ->map(fn ($s) => [$s->person_id, $s->direction, (int) $s->amount])->sortBy(fn ($s) => implode('|', $s))->values()->all();
        $new = collect($data['shares'] ?: [[Person::me()->id, PurchaseShare::SELF, $data['installment_amount']]])
            ->map(fn ($s) => isset($s['person_id']) ? [$s['person_id'], $s['direction'], (int) $s['amount']] : $s)
            ->sortBy(fn ($s) => implode('|', $s))->values()->all();

        return $current !== $new
            || (int) $purchase->installment_amount !== $data['installment_amount']
            || $purchase->installments_total !== (int) $data['installments_total']
            || $purchase->first_installment !== (int) $data['first_installment']
            || $purchase->is_fixed !== (bool) ($data['is_fixed'] ?? false)
            || $purchase->card_id !== $data['card']->id
            || ! $this->firstInvoiceMonth($purchase)->equalTo($data['invoice_month']->startOfMonth())
            || ! $purchase->purchase_date->equalTo($data['purchase_date']);
    }

    private function validate(array $data): void
    {
        if ($data['installment_amount'] <= 0) {
            throw ValidationException::withMessages(['installment_amount' => 'O valor precisa ser maior que zero.']);
        }
        if ($data['first_installment'] < 1 || $data['first_installment'] > $data['installments_total']) {
            throw ValidationException::withMessages(['first_installment' => 'A parcela atual precisa estar entre 1 e o total de parcelas.']);
        }
        if ($data['shares']) {
            $sum = array_sum(array_column($data['shares'], 'amount'));
            if ($sum !== $data['installment_amount']) {
                throw ValidationException::withMessages([
                    'shares' => sprintf('A divisão soma %s, mas a parcela vale %s.',
                        Money::format($sum), Money::format($data['installment_amount'])),
                ]);
            }
        }
    }
}
