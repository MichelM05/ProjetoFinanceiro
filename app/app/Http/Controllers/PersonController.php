<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Person;
use App\Models\Settlement;
use App\Services\BalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersonController extends Controller
{
    public function index(BalanceService $balances)
    {
        return view('people.index', [
            'balances' => $balances->byPerson()->sortByDesc(fn ($b) => abs($b->net))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:people,name',
        ], [
            'name.unique' => 'Já existe uma pessoa com esse nome.',
            'pix_key' => 'nullable|string|max:255',
        ]);
        $person = Person::create($data);

        if ($request->expectsJson()) {
            return response()->json($this->json($person), 201);
        }

        return redirect()->route('people.show', $person)->with('status', "{$person->name} adicionada(o).");
    }

    public function show(Person $person)
    {
        abort_if($person->is_me, 404);
        $limit = CarbonImmutable::now()->endOfMonth();

        $open = $person->debts()->open()->withPaid()->with('invoiceItem.invoice')
            ->orderBy('due_on')->orderBy('occurred_on')->orderBy('id')->get();
        [$current, $future] = $open->partition(fn (Debt $d) => $d->due_on->lte($limit));

        $settlements = Settlement::whereHas('debt', fn ($q) => $q->where('person_id', $person->id))
            ->with('debt')->orderByDesc('paid_on')->orderByDesc('id')->limit(50)->get();

        return view('people.show', [
            'person' => $person,
            'receivable' => $current->where('direction', Debt::RECEIVABLE)->values(),
            'payable' => $current->where('direction', Debt::PAYABLE)->values(),
            'future' => $future->values(),
            'settlements' => $settlements,
        ]);
    }

    /** Modal "Registrar pagamento" (aberto a partir do Painel). */
    public function payForm(Person $person)
    {
        abort_if($person->is_me, 404);

        return view('people._pay_form', $this->openTotals($person) + ['person' => $person, 'modal' => true]);
    }

    /** Modal "Cobrar": mensagem pronta para mandar no WhatsApp. */
    public function chargeForm(Person $person)
    {
        abort_if($person->is_me, 404);
        $limit = CarbonImmutable::now()->endOfMonth();
        $open = $person->debts()->open()->withPaid()->where('due_on', '<=', $limit)
            ->orderBy('due_on')->orderBy('occurred_on')->orderBy('id')->get();

        return view('people._charge', [
            'person' => $person,
            'me' => Person::me(),
            'receivable' => $open->where('direction', Debt::RECEIVABLE)->values(),
            'payable' => $open->where('direction', Debt::PAYABLE)->values(),
        ]);
    }

    /** Salva a minha chave Pix (usada na mensagem de cobrança). */
    public function updateMyPix(Request $request)
    {
        $data = $request->validate(['pix_key' => 'nullable|string|max:255']);
        Person::me()->update($data);

        return response()->json(['ok' => true]);
    }

    /** @return array{toReceive:int, toPay:int} */
    private function openTotals(Person $person): array
    {
        $limit = CarbonImmutable::now()->endOfMonth();
        $open = $person->debts()->open()->withPaid()->where('due_on', '<=', $limit)->get();

        return [
            'toReceive' => (int) $open->where('direction', Debt::RECEIVABLE)->sum(fn (Debt $d) => $d->remaining()),
            'toPay' => (int) $open->where('direction', Debt::PAYABLE)->sum(fn (Debt $d) => $d->remaining()),
        ];
    }

    public function update(Request $request, Person $person)
    {
        abort_if($person->is_me, 404);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('people', 'name')->ignore($person->id)],
            'pix_key' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ], ['name.unique' => 'Já existe uma pessoa com esse nome.']);
        // Só atualiza os campos enviados (o dropdown manda apenas o nome)
        $person->update($data);

        if ($request->expectsJson()) {
            return response()->json($this->json($person));
        }

        return back()->with('status', 'Dados salvos.');
    }

    private function json(Person $person): array
    {
        return ['id' => $person->id, 'name' => $person->name, 'is_me' => $person->is_me];
    }
}
