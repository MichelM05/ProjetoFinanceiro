<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Services\IncomeService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class IncomeController extends Controller
{
    public function __construct(private IncomeService $service) {}

    public function create(Request $request)
    {
        return view('incomes._form', ['income' => null, 'month' => $this->month($request)]);
    }

    public function store(Request $request)
    {
        $income = $this->service->create($this->input($request));

        return redirect()->route('dashboard', ['mes' => $this->month($request)->format('Y-m')])
            ->with('status', "Renda \"{$income->description}\" adicionada.");
    }

    public function edit(Request $request, Income $income)
    {
        return view('incomes._form', ['income' => $income, 'month' => $this->month($request)]);
    }

    public function update(Request $request, Income $income)
    {
        $from = $request->filled('from') ? $this->parseMonth($request->input('from'), 'from') : null;
        $this->service->update($income, $this->input($request), $from);

        return redirect()->route('dashboard', ['mes' => $this->month($request)->format('Y-m')])
            ->with('status', 'Renda atualizada.');
    }

    public function destroy(Request $request, Income $income)
    {
        $from = $request->filled('from') ? $this->parseMonth($request->input('from'), 'from') : null;
        $this->service->stop($income, $from);

        return redirect()->route('dashboard', ['mes' => $this->month($request)->format('Y-m')])
            ->with('status', 'Renda removida.');
    }

    private function input(Request $request): array
    {
        $v = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|string|max:20',
            'start_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'recurring' => 'boolean',
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $amount = Money::parse($v['amount']);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => "Valor inválido: {$v['amount']}"]);
        }
        $recurring = $request->boolean('recurring');

        return [
            'description' => trim($v['description']),
            'amount' => $amount,
            'start_month' => CarbonImmutable::createFromFormat('!Y-m', $v['start_month']),
            'recurring' => $recurring,
            'end_month' => $recurring && filled($v['end_month'] ?? null) ? CarbonImmutable::createFromFormat('!Y-m', $v['end_month']) : null,
            'notes' => $v['notes'] ?? null,
        ];
    }

    /** Mês do painel de onde o modal foi aberto (para voltar para ele). */
    private function month(Request $request): CarbonImmutable
    {
        $m = (string) $request->input('mes');

        return preg_match('/^\d{4}-\d{2}$/', $m) ? CarbonImmutable::createFromFormat('!Y-m', $m) : CarbonImmutable::now()->startOfMonth();
    }

    private function parseMonth(string $value, string $field): CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $value)) {
            throw ValidationException::withMessages([$field => 'Mês inválido.']);
        }

        return CarbonImmutable::createFromFormat('!Y-m', $value);
    }
}
