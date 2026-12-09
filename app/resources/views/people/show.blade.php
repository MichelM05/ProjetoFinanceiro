@extends('layouts.app')
@php
    $toReceive = $receivable->sum(fn ($d) => $d->remaining());
    $toPay = $payable->sum(fn ($d) => $d->remaining());
    $net = $toReceive - $toPay;
@endphp
@section('title', "{$person->name} · Financeiro")
@section('content')
<div class="page-head">
    <a class="btn sm" href="{{ route('people.index') }}">‹</a>
    <h1 class="grow">{{ $person->name }}</h1>
    <button class="btn sm" data-modal="#tpl-edit" title="Editar dados">✎</button>
</div>
<div class="inline" style="margin-bottom:14px">
    <button class="btn primary" data-modal="#tpl-pay">Registrar pagamento</button>
    <a class="btn" href="{{ route('people.charge', $person) }}" data-modal>Cobrar no WhatsApp</a>
    <button class="btn" data-modal="#tpl-loan">+ Empréstimo / avulso</button>
</div>

<div class="grid">
    <div class="card stat"><div class="label">{{ $person->name }} te deve</div><div class="value num pos">{{ brl($toReceive) }}</div></div>
    <div class="card stat"><div class="label">Você deve a {{ $person->name }}</div><div class="value num neg">{{ brl($toPay) }}</div></div>
    <div class="card stat"><div class="label">Saldo</div>
        <div class="value num {{ $net > 0 ? 'pos' : ($net < 0 ? 'neg' : '') }}">{{ brl(abs($net)) }}</div>
        <div class="hint">{{ $net > 0 ? 'a receber' : ($net < 0 ? 'a pagar' : 'quitado') }}@if ($toReceive && $toPay) · se acertarem só a diferença @endif</div></div>
</div>



@foreach ([['receivable', $receivable, "{$person->name} te deve"], ['payable', $payable, "Você deve a {$person->name}"]] as [$dir, $debts, $heading])
    <h2>{{ $heading }} <span class="muted small">({{ $debts->count() }})</span></h2>
    <div class="list">
        @forelse ($debts as $debt)
            <div class="row">
                <div class="grow">
                    <div class="title">{{ $debt->description }}</div>
                    <div class="meta">
                        <span>{{ $debt->occurred_on->format('d/m/Y') }}</span>
                        @if ($debt->invoiceItem)<span>fatura {{ $debt->invoiceItem->invoice->reference_month->locale('pt_BR')->translatedFormat('M/y') }}</span>@else<span class="chip">avulso</span>@endif
                        @if ($debt->status() === 'parcial')<span class="chip parcial">pago {{ brl($debt->paid()) }} de {{ brl($debt->amount) }}</span>@endif
                    </div>
                </div>
                <div class="end">
                    <div class="num" style="font-weight:600">{{ brl($debt->remaining()) }}</div>
                    <form method="POST" action="{{ route('debts.settle', $debt) }}" style="margin-top:4px">@csrf<button class="btn sm">Quitar</button></form>
                </div>
            </div>
        @empty
            <div class="empty">Nada em aberto.</div>
        @endforelse
    </div>
@endforeach

@if ($future->isNotEmpty())
    <h2>Próximas parcelas <span class="muted small">(faturas futuras)</span></h2>
    <div class="list">
        @foreach ($future as $debt)
            <div class="row">
                <div class="grow">
                    <div class="title">{{ $debt->description }}</div>
                    <div class="meta"><span>fatura {{ $debt->due_on->locale('pt_BR')->translatedFormat('M/y') }}</span>
                        <span class="chip {{ $debt->direction === 'payable' ? 'devo' : '' }}">{{ $debt->direction === 'payable' ? 'você deve' : 'te deve' }}</span></div>
                </div>
                <div class="end num">{{ brl($debt->remaining()) }}</div>
            </div>
        @endforeach
    </div>
@endif

<h2>Histórico de pagamentos</h2>
<div class="list">
    @forelse ($settlements as $s)
        <div class="row">
            <div class="grow">
                <div class="title">{{ $s->debt->description }}</div>
                <div class="meta"><span>{{ $s->paid_on->format('d/m/Y') }}</span>
                    <span class="chip {{ $s->debt->direction === 'payable' ? 'devo' : 'pago' }}">{{ $s->debt->direction === 'payable' ? 'você pagou' : 'recebido' }}</span>
                    @if ($s->notes)<span>{{ $s->notes }}</span>@endif</div>
            </div>
            <div class="end">
                <div class="num">{{ brl($s->amount) }}</div>
                <form method="POST" action="{{ route('settlements.destroy', $s) }}" onsubmit="return confirm('Desfazer este pagamento?')" style="margin-top:4px">@csrf @method('DELETE')<button class="btn sm danger">Desfazer</button></form>
            </div>
        </div>
    @empty
        <div class="empty">Nenhum pagamento registrado.</div>
    @endforelse
</div>


<template id="tpl-pay">
    @include('people._pay_form', ['modal' => true])
</template>
<template id="tpl-loan">
    <div class="modal-head"><h2>Lançamento avulso</h2><button type="button" class="btn sm" data-close aria-label="Fechar">✕</button></div>
    <form method="POST" action="{{ route('debts.store', $person) }}">
        @csrf
        <div class="form-errors"></div>
        <div class="field"><div class="segmented">
            <label><input type="radio" name="direction" value="receivable" checked> Emprestei para {{ $person->name }}</label>
            <label><input type="radio" name="direction" value="payable"> {{ $person->name }} me emprestou</label>
        </div></div>
        <div class="field"><label for="d-desc">Descrição</label><input id="d-desc" name="description" required autofocus maxlength="255" placeholder="Ex.: Empréstimo, Pix da conta de luz"></div>
        <div class="fields">
            <div class="field"><label for="d-amount">Valor (R$)</label><input id="d-amount" name="amount" inputmode="numeric" data-money required placeholder="0,00"></div>
            <div class="field"><label for="d-date">Data</label><input id="d-date" name="occurred_on" type="date" value="{{ now()->format('Y-m-d') }}" required></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Lançar</button></div>
    </form>
</template>
<template id="tpl-edit">
    <div class="modal-head"><h2>Dados de {{ $person->name }}</h2><button type="button" class="btn sm" data-close aria-label="Fechar">✕</button></div>
    <form method="POST" action="{{ route('people.update', $person) }}">
        @csrf @method('PUT')
        <div class="form-errors"></div>
        <div class="field"><label for="p-name">Nome</label><input id="p-name" name="name" value="{{ $person->name }}" required maxlength="100"></div>
        <div class="field"><label for="p-pix">Chave Pix</label><input id="p-pix" name="pix_key" value="{{ $person->pix_key }}" maxlength="255"></div>
        <div class="field"><label for="p-notes">Observações</label><textarea id="p-notes" name="notes" rows="2">{{ $person->notes }}</textarea></div>
        <div class="modal-actions"><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Salvar</button></div>
    </form>
</template>
@endsection
