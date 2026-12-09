<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Invoice;
use App\Services\BalanceService;
use App\Services\BudgetService;
use App\Services\InvoiceSummary;
use Carbon\CarbonImmutable;

class InvoiceController extends Controller
{
    public function index(InvoiceSummary $summary)
    {
        $invoices = Invoice::where('card_id', Card::default()->id)
            ->orderByDesc('reference_month')->get()
            ->map(fn (Invoice $invoice) => (object) ['invoice' => $invoice, 'totals' => $summary->totals($invoice)]);

        return view('invoices.index', ['invoices' => $invoices]);
    }

    public function current()
    {
        return redirect()->route('invoices.show', now()->format('Y-m'));
    }

    public function show(string $month, InvoiceSummary $summary, BalanceService $balances, BudgetService $budget)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month), 404);
        $reference = CarbonImmutable::createFromFormat('!Y-m', $month);

        $invoice = Invoice::where('card_id', Card::default()->id)->where('reference_month', $reference)->first();

        return view('invoices.show', [
            'month' => $reference,
            'invoice' => $invoice,
            'totals' => $invoice ? $summary->totals($invoice) : null,
            'budget' => $budget->forMonth($reference),
            'rows' => $invoice ? $summary->rows($invoice) : collect(),
            'balances' => $balances->byPerson($reference)
                ->filter(fn ($b) => $b->receivable || $b->payable || $b->receivable_future || $b->payable_future)
                ->sortByDesc(fn ($b) => abs($b->net))->values(),
        ]);
    }
}
