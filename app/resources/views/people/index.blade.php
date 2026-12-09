@extends('layouts.app')
@section('title', 'Pessoas · Financeiro')
@section('content')
<div class="page-head"><h1 class="grow">Pessoas</h1><button class="btn primary sm" data-modal="#tpl-new-person">+ Pessoa</button></div>
<div class="list" style="margin-top:14px">
    @forelse ($balances as $b)
        <a class="row" href="{{ route('people.show', $b->person) }}">
            <div class="grow">
                <div class="title">{{ $b->person->name }}</div>
                <div class="meta">
                    @if ($b->receivable)<span>te deve {{ brl($b->receivable) }}</span>@endif
                    @if ($b->payable)<span>você deve {{ brl($b->payable) }}</span>@endif
                    @if (! $b->receivable && ! $b->payable)<span>nada em aberto</span>@endif
                </div>
            </div>
            <div class="end num" style="font-weight:650">
                @if ($b->net > 0)<span class="pos">+{{ brl($b->net) }}</span>@elseif ($b->net < 0)<span class="neg">−{{ brl(-$b->net) }}</span>@else<span class="muted">—</span>@endif
            </div>
        </a>
    @empty
        <div class="empty">Nenhuma pessoa cadastrada.</div>
    @endforelse
</div>

<template id="tpl-new-person">
    <div class="modal-head"><h2>Adicionar pessoa</h2><button type="button" class="btn sm" data-close aria-label="Fechar">✕</button></div>
    <form method="POST" action="{{ route('people.store') }}">
        @csrf
        <div class="form-errors"></div>
        <div class="field"><label for="np-name">Nome</label><input id="np-name" name="name" required maxlength="100" autofocus></div>
        <div class="field"><label for="np-pix">Chave Pix (opcional)</label><input id="np-pix" name="pix_key" maxlength="255"></div>
        <div class="modal-actions"><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Adicionar</button></div>
    </form>
</template>
@endsection
