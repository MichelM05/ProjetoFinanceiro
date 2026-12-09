<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\InvoiceItem;
use App\Models\Person;
use App\Models\Settlement;
use App\Services\SettlementService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementController extends Controller
{
    public function __construct(private SettlementService $service) {}

    /** Pagamento solto: abate das dívidas mais antigas primeiro. */
    public function storeForPerson(Request $request, Person $person)
    {
        $v = $request->validate([
            'direction' => 'required|in:receivable,payable,net',
            'amount' => 'required|string',
            'paid_on' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $amount = $this->money($v['amount']);

        if ($v['direction'] === 'net') {
            $created = $this->service->settleNet($person, $amount, CarbonImmutable::now()->endOfMonth(), CarbonImmutable::parse($v['paid_on']), $v['notes'] ?? null);

            return back()->with('status', "Tudo acertado com {$person->name} (".count($created).' lançamento(s) quitado(s)).');
        }

        $created = $this->service->settleOldestFirst($person, $v['direction'], $amount, CarbonImmutable::parse($v['paid_on']), $v['notes'] ?? null);

        $verb = $v['direction'] === Debt::RECEIVABLE ? 'recebido de' : 'pago a';

        return back()->with('status', Money::format($amount)." {$verb} {$person->name}, abatido de ".count($created).' lançamento(s).');
    }

    public function settleDebt(Request $request, Debt $debt)
    {
        $v = $request->validate(['amount' => 'nullable|string', 'paid_on' => 'nullable|date']);
        $amount = filled($v['amount'] ?? null) ? $this->money($v['amount']) : null;
        $this->service->settle($debt, $amount, CarbonImmutable::parse($v['paid_on'] ?? 'today'));

        return back()->with('status', "\"{$debt->description}\" atualizado.");
    }

    /** Quita tudo o que está em aberto numa linha da fatura (todas as pessoas). */
    public function settleItem(InvoiceItem $item)
    {
        $count = $this->service->settleItem($item, CarbonImmutable::today());

        return back()->with('status', "\"{$item->purchase->description}\": {$count} pessoa(s) marcada(s) como paga(s).");
    }

    /**
     * Modal "Valor recebido / pago" de uma linha da fatura:
     *  - linha "eu devo": quanto eu já paguei;
     *  - demais: quanto cada pessoa já pagou + "outra pessoa pagou uma parte" (só nesta parcela).
     */
    public function receivedForm(InvoiceItem $item)
    {
        $item->load('purchase');
        $debts = $item->debts()->withPaid()->with('person')->get();
        $payable = $debts->where('direction', Debt::PAYABLE)->values();
        $owe = $payable->isNotEmpty();

        return view('invoices._received', [
            'item' => $item,
            'owe' => $owe,
            'debts' => ($owe ? $payable : $debts->where('direction', Debt::RECEIVABLE))->sortBy('person.name')->values(),
            'room' => $owe ? 0 : $item->amount - (int) $debts->sum('amount'),
            'people' => Person::others()->orderBy('name')->get(['id', 'name', 'is_me']),
        ]);
    }

    public function saveReceived(Request $request, InvoiceItem $item)
    {
        $v = $request->validate([
            'received' => 'array',
            'received.*' => 'nullable|string|max:20',
            'extra_person_id' => 'nullable|exists:people,id',
            'extra_amount' => 'nullable|string|max:20',
            'paid_on' => 'required|date',
        ], ['extra_person_id.exists' => 'Escolha quem pagou.']);

        $debts = $item->debts()->with('person')->get()->keyBy('id');
        $paidOn = CarbonImmutable::parse($v['paid_on']);
        $values = [];
        foreach ($v['received'] ?? [] as $id => $value) {
            abort_unless($debts->has($id), 404);
            $values[$id] = filled($value) ? $this->cents($value, "received.{$id}") : 0;
        }
        $extra = filled($v['extra_amount'] ?? null) ? $this->cents($v['extra_amount'], 'extra_amount') : 0;

        DB::transaction(function () use ($values, $debts, $paidOn, $extra, $v, $item) {
            foreach ($values as $id => $cents) {
                $debt = $debts[$id];
                // Pagamento avulso zerado: some a dívida (a parte volta a ser minha)
                if ($cents === 0 && $debt->notes === self::EXTRA_NOTE) {
                    $debt->delete();

                    continue;
                }
                $this->service->setPaid($debt, $cents, $paidOn);
            }

            if ($extra > 0) {
                $this->addExtraPayment($item, (int) ($v['extra_person_id'] ?? 0), $extra, $paidOn);
            }
        });

        return back()->with('status', "Valores de \"{$item->purchase->description}\" atualizados.");
    }

    private const EXTRA_NOTE = 'Pagou parte de uma compra (informado na fatura).';

    /** Alguém pagou parte de uma linha: vira uma dívida desta parcela já quitada. */
    private function addExtraPayment(InvoiceItem $item, int $personId, int $amount, CarbonImmutable $paidOn): void
    {
        $person = Person::find($personId);
        if (! $person || $person->is_me) {
            throw ValidationException::withMessages(['extra_person_id' => 'Escolha quem pagou.']);
        }
        if ($item->debts()->where('direction', Debt::PAYABLE)->exists()) {
            throw ValidationException::withMessages(['extra_amount' => 'Nesta compra é você quem deve.']);
        }
        $room = $item->amount - (int) $item->debts()->sum('amount');
        if ($amount > $room) {
            throw ValidationException::withMessages(['extra_amount' => 'O valor passa do que é seu nesta parcela ('.Money::format($room).').']);
        }

        $debt = $item->debts()->where('person_id', $person->id)->where('direction', Debt::RECEIVABLE)->first();
        if ($debt) {
            // A pessoa já participa: aumenta a parte dela e registra o pagamento
            $debt->update(['amount' => $debt->amount + $amount]);
            $debt->settlements()->create(['amount' => $amount, 'paid_on' => $paidOn, 'notes' => self::EXTRA_NOTE]);

            return;
        }

        $item->loadMissing('purchase');
        $debt = $item->debts()->create([
            'person_id' => $person->id,
            'direction' => Debt::RECEIVABLE,
            'amount' => $amount,
            'description' => $item->purchase->description.($item->purchase->installments_total > 1 ? " ({$item->installment_number}/{$item->purchase->installments_total})" : ''),
            'occurred_on' => $paidOn,
            'due_on' => $item->invoice->reference_month,
            'notes' => self::EXTRA_NOTE,
        ]);
        $debt->settlements()->create(['amount' => $amount, 'paid_on' => $paidOn, 'notes' => self::EXTRA_NOTE]);
    }

    private function cents(string $value, string $field): int
    {
        try {
            return Money::parse($value);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages([$field => "Valor inválido: {$value}"]);
        }
    }

    /** Desfaz todos os pagamentos de uma dívida (volta a pendente). */
    public function unsettleDebt(Debt $debt)
    {
        $debt->settlements()->delete();

        return back()->with('status', "\"{$debt->description}\" de {$debt->person->name} voltou para pendente.");
    }

    public function destroy(Settlement $settlement)
    {
        $settlement->delete();

        return back()->with('status', 'Pagamento desfeito.');
    }

    private function money(string $value): int
    {
        try {
            return Money::parse($value);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => "Valor inválido: {$value}"]);
        }
    }
}
