@extends('layouts.app')
@section('title', 'Revisar · Financeiro')
@section('content')
<h1>Compras para revisar</h1>
<p class="muted small">A importação não conseguiu entender estas linhas com segurança. Abra cada uma, ajuste a divisão e desmarque "Precisa de revisão".</p>
<div class="list">
    @forelse ($purchases as $p)
        <a class="row" href="{{ route('purchases.edit', $p) }}" data-modal>
            <div class="grow">
                <div class="title">{{ $p->description }}</div>
                <div class="meta"><span>{{ $p->purchase_date->format('d/m/Y') }}</span>@if ($p->notes)<span>“{{ $p->notes }}”</span>@endif</div>
                @if ($p->review_note)<div class="small" style="color:var(--warn);margin-top:4px">{{ $p->review_note }}</div>@endif
            </div>
            <div class="end num">{{ brl($p->installment_amount) }}</div>
        </a>
    @empty
        <div class="empty">Nada para revisar. ✅</div>
    @endforelse
</div>
@endsection
