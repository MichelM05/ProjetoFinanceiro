<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Category;
use App\Models\FundingSource;
use App\Models\Person;
use App\Models\Purchase;
use App\Models\PurchaseShare;
use App\Services\PurchaseService;
use App\Services\ShareCalculator;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $service) {}

    public function create(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes'))
            ? $request->query('mes') : now()->format('Y-m');

        return $this->formView([
            'purchase' => null,
            'values' => [
                'type' => 'mine',
                'purchase_date' => now()->format('Y-m-d'),
                'invoice_month' => $month,
                'installments_total' => 1,
                'first_installment' => 1,
                'is_fixed' => false,
                'kind' => null,
                'participants' => [],
                'include_me' => false,
                'custom' => [],
            ],
            ...$this->options(),
        ]);
    }

    public function store(Request $request)
    {
        $purchase = $this->service->create($this->input($request));

        return redirect()->route('invoices.show', $this->service->firstInvoiceMonth($purchase)->format('Y-m'))
            ->with('status', "Compra \"{$purchase->description}\" lançada.");
    }

    public function edit(Purchase $purchase)
    {
        $purchase->load('shares');
        $shares = $purchase->shares;
        $payable = $shares->firstWhere('direction', PurchaseShare::PAYABLE);
        $split = $shares->count() > 1 || $shares->contains('direction', PurchaseShare::RECEIVABLE);

        return $this->formView([
            'purchase' => $purchase,
            'locked' => $purchase->hasSettlements(),
            'values' => [
                'type' => $payable ? 'owe' : ($split ? 'split' : 'mine'),
                'description' => $purchase->description,
                'purchase_date' => $purchase->purchase_date->format('Y-m-d'),
                'invoice_month' => $this->service->firstInvoiceMonth($purchase)->format('Y-m'),
                'amount' => Money::format($purchase->installment_amount, false),
                'installments_total' => $purchase->installments_total,
                'first_installment' => $purchase->first_installment,
                'is_fixed' => $purchase->is_fixed,
                'kind' => $purchase->kind,
                'fixed_until' => $purchase->fixed_until?->format('Y-m'),
                'owe_person_id' => $payable?->person_id,
                // "Eu" não aparece na lista de pessoas: vira a opção "Dividir comigo"
                'participants' => $split ? $shares->where('direction', '!=', PurchaseShare::SELF)->pluck('person_id')->values()->all() : [],
                'include_me' => $shares->contains('direction', PurchaseShare::SELF),
                // Mostra os valores atuais como personalizados só se a divisão não for igual
                'custom' => $split && ! $this->isEqualSplit($shares->pluck('amount')->all())
                    ? $shares->mapWithKeys(fn ($s) => [$s->person_id => Money::format($s->amount, false)])->all() : [],
                'category' => $purchase->category?->name,
                'funding' => $purchase->fundingSource?->name,
                'notes' => $purchase->notes,
                'needs_review' => $purchase->needs_review,
            ],
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Purchase $purchase)
    {
        $this->service->update($purchase, $this->input($request));

        return redirect()->route('invoices.show', $this->service->firstInvoiceMonth($purchase)->format('Y-m'))
            ->with('status', "Compra \"{$purchase->description}\" atualizada.");
    }

    public function destroy(Purchase $purchase)
    {
        $month = $this->service->firstInvoiceMonth($purchase)->format('Y-m');
        $this->service->delete($purchase);

        return redirect()->route('invoices.show', $month)->with('status', 'Compra excluída.');
    }

    /** Dentro de um modal (cabeçalho X-Modal) devolve só o formulário; senão, a página completa. */
    private function formView(array $data)
    {
        $modal = request()->hasHeader('X-Modal');

        return view($modal ? 'purchases._form' : 'purchases.form', [...$data, 'modal' => $modal]);
    }

    public function review()
    {
        return view('purchases.review', [
            'purchases' => Purchase::where('needs_review', true)->with('items.invoice')->orderBy('purchase_date')->get(),
        ]);
    }

    private function options(): array
    {
        return [
            'people' => Person::orderByDesc('is_me')->orderBy('name')->get(),
            'categories' => Category::orderBy('name')->pluck('name'),
            'fundings' => FundingSource::orderBy('name')->pluck('name'),
        ];
    }

    /** Divisão igual = diferença máxima de 1 centavo entre as partes. */
    private function isEqualSplit(array $amounts): bool
    {
        return max($amounts) - min($amounts) <= 1;
    }

    /** Converte o formulário no formato esperado pelo PurchaseService. */
    private function input(Request $request): array
    {
        $v = $request->validate([
            'description' => 'required|string|max:255',
            'purchase_date' => 'required|date',
            'invoice_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => 'required|string',
            'installments_total' => 'required|integer|min:1|max:99',
            'first_installment' => 'required|integer|min:1|max:99',
            'is_fixed' => 'boolean',
            'kind' => 'nullable|in:essential,lifestyle',
            'fixed_until' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'type' => 'required|in:mine,split,owe',
            'owe_person_id' => 'required_if:type,owe|nullable|exists:people,id',
            'participants' => 'required_if:type,split|array',
            'participants.*' => 'exists:people,id',
            'include_me' => 'boolean',
            'custom' => 'array',
            'category' => 'nullable|string|max:100',
            'funding' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'needs_review' => 'boolean',
        ], [
            'owe_person_id.required_if' => 'Escolha a quem você deve.',
            'participants.required_if' => 'Escolha quem participa da divisão.',
        ]);

        $amount = $this->money($v['amount'], 'amount');
        $fixed = $request->boolean('is_fixed');
        $until = $fixed && filled($v['fixed_until'] ?? null) ? CarbonImmutable::createFromFormat('!Y-m', $v['fixed_until']) : null;
        if ($until && $until->lt(CarbonImmutable::createFromFormat('!Y-m', $v['invoice_month']))) {
            throw ValidationException::withMessages(['fixed_until' => 'A última fatura não pode ser antes da primeira.']);
        }
        $me = Person::me();

        $shares = match ($v['type']) {
            'mine' => [],
            'owe' => [['person_id' => (int) $v['owe_person_id'], 'direction' => PurchaseShare::PAYABLE, 'amount' => $amount]],
            // Sem "Dividir comigo", as pessoas escolhidas pagam o valor todo
            'split' => $this->splitShares(
                $amount,
                [...array_map('intval', $v['participants']), ...($request->boolean('include_me') ? [$me->id] : [])],
                $v['custom'] ?? [],
                $me,
            ),
        };

        return [
            'card' => Card::default(),
            'description' => $v['description'],
            'purchase_date' => CarbonImmutable::parse($v['purchase_date']),
            'invoice_month' => CarbonImmutable::createFromFormat('!Y-m', $v['invoice_month']),
            'installment_amount' => $amount,
            // Gasto fixo não tem parcelas: cada fatura é um lançamento novo
            'installments_total' => $fixed ? 1 : (int) $v['installments_total'],
            'first_installment' => $fixed ? 1 : (int) $v['first_installment'],
            'is_fixed' => $fixed,
            // Sem o campo no envio (ex.: telas antigas), mantém o tipo que já existia
            'kind' => $request->has('kind') ? ($v['kind'] ?? null) : $request->route('purchase')?->kind,
            'fixed_until' => $until,
            // Categoria e "Pago com" não estão mais no formulário: ao editar, mantém o que já existia
            'category_id' => $request->has('category')
                ? (filled($v['category']) ? Category::firstOrCreate(['name' => trim($v['category'])])->id : null)
                : $request->route('purchase')?->category_id,
            'funding_source_id' => $request->has('funding')
                ? (filled($v['funding']) ? FundingSource::firstOrCreate(['name' => trim($v['funding'])])->id : null)
                : $request->route('purchase')?->funding_source_id,
            'notes' => $v['notes'] ?? null,
            'needs_review' => $request->boolean('needs_review'),
            'review_note' => $request->boolean('needs_review') ? $request->route('purchase')?->review_note : null,
            'shares' => $shares,
        ];
    }

    /** Converte os valores personalizados do formulário e calcula a divisão. */
    private function splitShares(int $amount, array $ids, array $custom, Person $me): array
    {
        $fixed = [];
        foreach ($ids as $id) {
            if (filled($custom[$id] ?? null)) {
                $fixed[$id] = $this->money($custom[$id], "custom.{$id}");
            }
        }

        return app(ShareCalculator::class)->split($amount, $ids, $fixed, $me);
    }

    private function money(string $value, string $field): int
    {
        try {
            return Money::parse($value);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages([$field => "Valor inválido: {$value}"]);
        }
    }
}
