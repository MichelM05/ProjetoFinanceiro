@extends('layouts.app')
@section('title', 'Faturas · Financeiro')
@section('content')
<div class="page-head"><h1 class="grow">Faturas</h1><a class="btn sm" href="{{ route('invoices.show', now()->format('Y-m')) }}">Mês atual</a></div>
<div class="list">
    @forelse ($invoices as $row)
        <a class="row" href="{{ route('invoices.show', $row->invoice->reference_month->format('Y-m')) }}">
            <div class="grow">
                <div class="title">{{ $row->invoice->label() }}</div>
                <div class="meta"><span>{{ $row->totals->count }} lançamento(s)</span><span>sua parte {{ brl($row->totals->mine) }}</span>
                    @if ($row->totals->pending)<span class="chip pendente">falta receber {{ brl($row->totals->pending) }}</span>@endif</div>
            </div>
            <div class="end num" style="font-weight:650">{{ brl($row->totals->total) }}</div>
        </a>
    @empty
        <div class="empty">Nenhuma fatura ainda. Lance uma compra para começar.</div>
    @endforelse
</div>
<a class="btn primary fab" href="{{ route('purchases.create') }}" data-modal>+ Compra</a>
@endsection
