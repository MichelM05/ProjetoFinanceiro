<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\Investment;
use App\Models\InvestmentMovement;
use App\Services\InvestmentService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvestmentController extends Controller
{
    public function __construct(private InvestmentService $service) {}

    public function index()
    {
        $month = CarbonImmutable::now()->startOfMonth();
        $income = (int) Income::forMonth($month)->sum('amount');

        return view('investments.index', [
            'o' => $this->service->overview(),
            'month' => $month,
            'income' => $income,
            'thisMonth' => $this->service->netForMonth($month),
            'goal' => (int) round($income * 0.2),
            'history' => $this->service->lastMonths($month),
        ]);
    }

    public function create()
    {
        return view('investments._form', ['investment' => null]);
    }

    public function store(Request $request)
    {
        $v = $this->validateInvestment($request);
        $investment = Investment::create([
            'name' => $v['name'], 'type' => $v['type'], 'notes' => $v['notes'] ?? null,
        ]);
        // "Já tenho aplicado": vira o saldo atual (não é aporte deste mês)
        if (filled($v['balance'] ?? null)) {
            $investment->update(['current_balance' => $this->money($v['balance'], 'balance'), 'balance_updated_on' => now()->toDateString()]);
        }

        return redirect()->route('investments.index')->with('status', "Investimento \"{$investment->name}\" criado.");
    }

    public function edit(Investment $investment)
    {
        return view('investments._form', ['investment' => $investment]);
    }

    public function update(Request $request, Investment $investment)
    {
        $v = $this->validateInvestment($request);
        $investment->update(['name' => $v['name'], 'type' => $v['type'], 'notes' => $v['notes'] ?? null]);

        return redirect()->route('investments.index')->with('status', 'Investimento atualizado.');
    }

    public function destroy(Investment $investment)
    {
        $investment->delete();

        return redirect()->route('investments.index')->with('status', "\"{$investment->name}\" excluído.");
    }

    /** Modal de aporte/resgate ou de "atualizar saldo". */
    public function movementForm(Request $request, Investment $investment)
    {
        $mode = in_array($request->query('tipo'), ['deposit', 'withdraw', 'balance'], true) ? $request->query('tipo') : 'deposit';

        return view('investments._movement', ['investment' => $investment->load('movements'), 'mode' => $mode]);
    }

    public function storeMovement(Request $request, Investment $investment)
    {
        $v = $request->validate([
            'mode' => 'required|in:deposit,withdraw,balance',
            'amount' => 'required|string|max:20',
            'moved_on' => 'required|date',
            'notes' => 'nullable|string|max:2000',
        ]);
        $amount = $this->money($v['amount'], 'amount');

        if ($v['mode'] === 'balance') {
            $investment->update(['current_balance' => $amount, 'balance_updated_on' => $v['moved_on']]);

            return redirect()->route('investments.index')->with('status', "Saldo de \"{$investment->name}\" atualizado.");
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'O valor precisa ser maior que zero.']);
        }
        if ($v['mode'] === 'withdraw' && $amount > $investment->load('movements')->balance()) {
            throw ValidationException::withMessages(['amount' => 'O resgate é maior que o saldo ('.Money::format($investment->balance()).').']);
        }
        $investment->movements()->create([
            'direction' => $v['mode'], 'amount' => $amount, 'moved_on' => $v['moved_on'], 'notes' => $v['notes'] ?? null,
        ]);

        return redirect()->route('investments.index')
            ->with('status', ($v['mode'] === 'deposit' ? 'Aporte' : 'Resgate')." de ".Money::format($amount)." registrado.");
    }

    public function destroyMovement(InvestmentMovement $movement)
    {
        $movement->delete();

        return redirect()->route('investments.index')->with('status', 'Movimento excluído.');
    }

    private function validateInvestment(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(Investment::TYPES))],
            'balance' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:2000',
        ]);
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
