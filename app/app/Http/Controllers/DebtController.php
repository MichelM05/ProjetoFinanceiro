<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Person;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Lançamentos avulsos (empréstimos, Pix...), fora do cartão. */
class DebtController extends Controller
{
    public function store(Request $request, Person $person)
    {
        abort_if($person->is_me, 404);
        $v = $request->validate([
            'direction' => 'required|in:receivable,payable',
            'amount' => 'required|string',
            'description' => 'required|string|max:255',
            'occurred_on' => 'required|date',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $amount = Money::parse($v['amount']);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => "Valor inválido: {$v['amount']}"]);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'O valor precisa ser maior que zero.']);
        }

        $date = CarbonImmutable::parse($v['occurred_on']);
        $person->debts()->create([
            'direction' => $v['direction'],
            'amount' => $amount,
            'description' => $v['description'],
            'occurred_on' => $date,
            'due_on' => $date,
            'notes' => $v['notes'] ?? null,
        ]);

        return back()->with('status', 'Lançamento registrado.');
    }

    public function destroy(Debt $debt)
    {
        abort_if($debt->invoice_item_id !== null, 422, 'Dívidas de compras no cartão são alteradas pela compra.');
        $debt->delete();

        return back()->with('status', 'Lançamento excluído.');
    }
}
