<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SettlementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', \App\Http\Middleware\SyncFixedExpenses::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


    Route::get('/', [InvoiceController::class, 'current'])->name('home');
    Route::get('/painel', DashboardController::class)->name('dashboard');

    // Investimentos
    Route::get('/investimentos', [InvestmentController::class, 'index'])->name('investments.index');
    Route::get('/investimentos/novo', [InvestmentController::class, 'create'])->name('investments.create');
    Route::post('/investimentos', [InvestmentController::class, 'store'])->name('investments.store');
    Route::get('/investimentos/{investment}/editar', [InvestmentController::class, 'edit'])->name('investments.edit');
    Route::put('/investimentos/{investment}', [InvestmentController::class, 'update'])->name('investments.update');
    Route::delete('/investimentos/{investment}', [InvestmentController::class, 'destroy'])->name('investments.destroy');
    Route::get('/investimentos/{investment}/movimento', [InvestmentController::class, 'movementForm'])->name('investments.movement');
    Route::post('/investimentos/{investment}/movimentos', [InvestmentController::class, 'storeMovement'])->name('investments.movements.store');
    Route::delete('/movimentos/{movement}', [InvestmentController::class, 'destroyMovement'])->name('investments.movements.destroy');

    // Renda (salário e extras)
    Route::get('/rendas/nova', [IncomeController::class, 'create'])->name('incomes.create');
    Route::post('/rendas', [IncomeController::class, 'store'])->name('incomes.store');
    Route::get('/rendas/{income}/editar', [IncomeController::class, 'edit'])->name('incomes.edit');
    Route::put('/rendas/{income}', [IncomeController::class, 'update'])->name('incomes.update');
    Route::delete('/rendas/{income}', [IncomeController::class, 'destroy'])->name('incomes.destroy');

    Route::get('/faturas', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/faturas/{month}', [InvoiceController::class, 'show'])->name('invoices.show');

    Route::get('/compras/nova', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/compras', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/compras/{purchase}/editar', [PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/compras/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('/compras/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    Route::get('/revisar', [PurchaseController::class, 'review'])->name('purchases.review');

    Route::get('/pessoas', [PersonController::class, 'index'])->name('people.index');
    Route::post('/pessoas', [PersonController::class, 'store'])->name('people.store');
    Route::get('/pessoas/{person}', [PersonController::class, 'show'])->name('people.show');
    Route::put('/pessoas/{person}', [PersonController::class, 'update'])->name('people.update');
    Route::get('/pessoas/{person}/pagamento', [PersonController::class, 'payForm'])->name('people.pay-form');
    Route::get('/pessoas/{person}/cobrar', [PersonController::class, 'chargeForm'])->name('people.charge');
    Route::post('/minha-chave-pix', [PersonController::class, 'updateMyPix'])->name('me.pix');
    Route::post('/pessoas/{person}/pagamentos', [SettlementController::class, 'storeForPerson'])->name('people.settle');
    Route::post('/pessoas/{person}/lancamentos', [DebtController::class, 'store'])->name('debts.store');

    Route::post('/dividas/{debt}/quitar', [SettlementController::class, 'settleDebt'])->name('debts.settle');
    Route::delete('/dividas/{debt}/pagamentos', [SettlementController::class, 'unsettleDebt'])->name('debts.unsettle');
    Route::delete('/dividas/{debt}', [DebtController::class, 'destroy'])->name('debts.destroy');
    Route::post('/itens/{item}/quitar', [SettlementController::class, 'settleItem'])->name('items.settle');
    Route::get('/itens/{item}/recebido', [SettlementController::class, 'receivedForm'])->name('items.received.form');
    Route::put('/itens/{item}/recebido', [SettlementController::class, 'saveReceived'])->name('items.received');
    Route::delete('/pagamentos/{settlement}', [SettlementController::class, 'destroy'])->name('settlements.destroy');
});
