<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\InvoiceItem;
use App\Models\Person;
use App\Models\Settlement;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    /** Quita (total ou parcialmente) uma dívida. Sem valor = quita o restante. */
    public function settle(Debt $debt, ?int $amount, CarbonImmutable $paidOn, ?string $notes = null): Settlement
    {
        $remaining = $debt->remaining();
        $amount ??= $remaining;

        if ($amount <= 0 || $amount > $remaining) {
            throw ValidationException::withMessages([
                'amount' => 'Informe um valor entre R$ 0,01 e '.Money::format($remaining).'.',
            ]);
        }

        return $debt->settlements()->create(['amount' => $amount, 'paid_on' => $paidOn, 'notes' => $notes]);
    }

    /**
     * Registra um pagamento "solto" de/para uma pessoa e abate das dívidas mais antigas primeiro.
     *
     * @return list<Settlement>
     */
    public function settleOldestFirst(Person $person, string $direction, int $amount, CarbonImmutable $paidOn, ?string $notes = null): array
    {
        return DB::transaction(function () use ($person, $direction, $amount, $paidOn, $notes) {
            $debts = $person->debts()->where('direction', $direction)->open()->withPaid()
                ->orderBy('due_on')->orderBy('occurred_on')->orderBy('id')->lockForUpdate()->get();

            $available = $debts->sum(fn (Debt $d) => $d->remaining());
            if ($amount <= 0 || $amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'Informe um valor entre R$ 0,01 e '.Money::format($available).' (total em aberto).',
                ]);
            }

            $created = [];
            foreach ($debts as $debt) {
                if ($amount === 0) {
                    break;
                }
                $part = min($amount, $debt->remaining());
                $created[] = $debt->settlements()->create(['amount' => $part, 'paid_on' => $paidOn, 'notes' => $notes]);
                $amount -= $part;
            }

            return $created;
        });
    }

    /** Quita o restante de todas as dívidas abertas de uma parcela. Retorna quantas foram quitadas. */
    public function settleItem(InvoiceItem $item, CarbonImmutable $paidOn): int
    {
        return DB::transaction(function () use ($item, $paidOn) {
            $debts = $item->debts()->open()->withPaid()->lockForUpdate()->get();
            foreach ($debts as $debt) {
                $this->settle($debt, null, $paidOn);
            }

            return $debts->count();
        });
    }

    /**
     * Define quanto já foi pago de uma dívida (ex.: "recebi R$ 20 dos R$ 31,25").
     * Se aumentou, registra a diferença como novo pagamento; se diminuiu, desfaz os pagamentos mais recentes.
     */
    public function setPaid(Debt $debt, int $total, CarbonImmutable $paidOn): void
    {
        DB::transaction(function () use ($debt, $total, $paidOn) {
            $debt = Debt::whereKey($debt->id)->lockForUpdate()->firstOrFail();
            if ($total < 0 || $total > $debt->amount) {
                throw ValidationException::withMessages([
                    "received.{$debt->id}" => "{$debt->person->name}: o valor recebido precisa ficar entre R$ 0,00 e ".Money::format($debt->amount).'.',
                ]);
            }

            $delta = $total - (int) $debt->settlements()->sum('amount');
            if ($delta > 0) {
                $debt->settlements()->create(['amount' => $delta, 'paid_on' => $paidOn, 'notes' => 'Valor recebido informado na fatura.']);
            }

            foreach ($delta < 0 ? $debt->settlements()->orderByDesc('paid_on')->orderByDesc('id')->get() : [] as $settlement) {
                if ($delta === 0) {
                    break;
                }
                $cut = min(-$delta, $settlement->amount);
                $cut === $settlement->amount ? $settlement->delete() : $settlement->update(['amount' => $settlement->amount - $cut]);
                $delta += $cut;
            }
        });
    }

    /**
     * Acerto pela diferença: quita tudo o que está em aberto (até $until) nos dois sentidos.
     * $amount precisa ser exatamente a diferença, para evitar acertos com valor errado.
     *
     * @return list<Settlement>
     */
    public function settleNet(Person $person, int $amount, CarbonImmutable $until, CarbonImmutable $paidOn, ?string $notes = null): array
    {
        return DB::transaction(function () use ($person, $amount, $until, $paidOn, $notes) {
            $debts = $person->debts()->open()->withPaid()->where('due_on', '<=', $until->toDateString())->lockForUpdate()->get();
            $net = $debts->sum(fn (Debt $d) => $d->direction === Debt::RECEIVABLE ? $d->remaining() : -$d->remaining());

            if ($amount !== abs($net)) {
                throw ValidationException::withMessages([
                    'amount' => 'Para acertar a diferença, o valor precisa ser '.Money::format(abs($net)).'.',
                ]);
            }

            $note = trim('Acerto pela diferença. '.($notes ?? ''));

            return $debts->map(fn (Debt $d) => $d->settlements()->create([
                'amount' => $d->remaining(), 'paid_on' => $paidOn, 'notes' => $note,
            ]))->all();
        });
    }
}
