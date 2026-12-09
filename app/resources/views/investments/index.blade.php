@extends('layouts.app')
@section('title', 'Investimentos · Financeiro')
@php
    $pct = $goal > 0 ? min(100, max(0, $thisMonth / $goal * 100)) : 0;
    $maxHist = max(1, $history->max('net'));
    $monthName = $month->locale('pt_BR')->translatedFormat('F');
@endphp

@push('head')
<style>
    :root { --b-inv: #f2a600; }
    @media (prefers-color-scheme: dark) { :root { --b-inv: #d28e05; } }
    .inv-kpis { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); margin-bottom: 16px; }
    .inv-kpis .label { color: var(--muted); font-size: .85rem; }
    .inv-kpis .value { font-size: 1.5rem; font-weight: 700; margin-top: 2px; }
    .inv-kpis .hint { color: var(--muted); font-size: .8rem; margin-top: 4px; }
    .goal-bar { height: 10px; border-radius: 999px; background: var(--track); overflow: hidden; margin-top: 8px; }
    .goal-bar span { display: block; height: 100%; background: var(--b-inv); border-radius: 999px; }
    .inv-cols { display: grid; gap: 16px; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); align-items: start; }
    @media (max-width: 900px) { .inv-cols { grid-template-columns: 1fr; } }
    .inv-item { border-top: 1px solid var(--border); padding: 12px 0; }
    .inv-item:first-of-type { border-top: 0; }
    .inv-item .top { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
    .inv-item .name { font-weight: 650; flex: 1; color: var(--text); }
    .inv-item .bal { font-weight: 700; font-variant-numeric: tabular-nums; }
    .inv-item .meta { color: var(--muted); font-size: .8rem; margin: 2px 0 8px; }
    .inv-item .actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .inv-item details { margin-top: 8px; font-size: .85rem; }
    .mv { display: flex; gap: 8px; align-items: center; padding: 4px 0; border-bottom: 1px dashed var(--border); }
    .mv .grow { flex: 1; }
    .hist { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 8px; align-items: end; height: 140px; padding-top: 18px; border-bottom: 1px solid var(--border); }
    .hist .col { display: flex; flex-direction: column; justify-content: flex-end; height: 100%; position: relative; }
    .hist .bar { background: var(--b-inv); border-radius: 4px 4px 0 0; min-height: 2px; }
    .hist .val { position: absolute; left: 50%; transform: translateX(-50%); font-size: .7rem; font-weight: 650; white-space: nowrap; }
    .hist-labels { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 8px; font-size: .75rem; color: var(--muted); text-align: center; margin-top: 6px; }
</style>
@endpush

@section('content')
<div class="page-head">
    <h1 style="margin:0; flex:1">Investimentos</h1>
    <a class="btn primary sm" href="{{ route('investments.create') }}" data-modal>+ Investimento</a>
</div>

<div class="inv-kpis">
    <div class="card">
        <div class="label">Patrimônio investido</div>
        <div class="value num">{{ brl($o->balance) }}</div>
        <div class="hint">soma do saldo de {{ $o->investments->count() }} investimento(s)</div>
    </div>
    <div class="card">
        <div class="label">Rendimento</div>
        <div class="value num" style="color: {{ ($o->gain ?? 0) >= 0 ? 'var(--pos)' : 'var(--neg)' }}">{{ $o->gain === null ? '—' : ($o->gain >= 0 ? '+ ' : '− ').brl(abs($o->gain)) }}</div>
        <div class="hint">{{ $o->gain === null ? 'use "Atualizar saldo" para ver quanto rendeu' : 'saldo menos o que você aportou ('.brl($o->invested).')' }}</div>
    </div>
    <div class="card">
        <div class="label">Investido em {{ $monthName }}</div>
        <div class="value num">{{ brl($thisMonth) }}</div>
        @if ($income)
            <div class="goal-bar" role="img" aria-label="{{ round($pct) }}% da meta de 20%"><span style="width: {{ $pct }}%"></span></div>
            <div class="hint">{{ number_format($thisMonth / $income * 100, 1, ',', '.') }}% do salário · meta 20% = {{ brl($goal) }}
                {{ $thisMonth >= $goal ? '✓ meta batida' : '· faltam '.brl($goal - max(0, $thisMonth)) }}</div>
        @else
            <div class="hint">Cadastre seu salário no <a href="{{ route('dashboard') }}">Painel</a> para ver a meta de 20%.</div>
        @endif
    </div>
</div>

<div class="inv-cols">
    <section class="card">
        <h2 style="margin:0 0 6px; font-size:1.05rem">Meus investimentos</h2>
        @forelse ($o->investments as $inv)
            <div class="inv-item">
                <div class="top">
                    <a class="name" href="{{ route('investments.edit', $inv) }}" data-modal title="Editar">{{ $inv->name }}</a>
                    <span class="bal">{{ brl($inv->balance()) }}</span>
                </div>
                <div class="meta">{{ $inv->typeLabel() }} · aportado {{ brl($inv->invested()) }}
                    @if ($inv->current_balance !== null) · saldo informado em {{ $inv->balance_updated_on->format('d/m/y') }} @endif
                    @if ($inv->notes) · {{ $inv->notes }} @endif</div>
                <div class="actions">
                    <a class="btn sm primary" href="{{ route('investments.movement', [$inv, 'tipo' => 'deposit']) }}" data-modal>+ Aporte</a>
                    <a class="btn sm" href="{{ route('investments.movement', [$inv, 'tipo' => 'withdraw']) }}" data-modal>Resgate</a>
                    <a class="btn sm" href="{{ route('investments.movement', [$inv, 'tipo' => 'balance']) }}" data-modal>Atualizar saldo</a>
                </div>
                @if ($inv->movements->isNotEmpty())
                    <details>
                        <summary>Histórico ({{ $inv->movements->count() }})</summary>
                        @foreach ($inv->movements as $mv)
                            <div class="mv">
                                <span class="muted">{{ $mv->moved_on->format('d/m/y') }}</span>
                                <span class="grow">{{ $mv->direction === 'deposit' ? 'Aporte' : 'Resgate' }}@if ($mv->notes) · {{ $mv->notes }}@endif</span>
                                <span class="num" style="color: {{ $mv->direction === 'deposit' ? 'var(--pos)' : 'var(--neg)' }}">{{ $mv->direction === 'deposit' ? '+' : '−' }} {{ brl($mv->amount) }}</span>
                                <form method="POST" action="{{ route('investments.movements.destroy', $mv) }}" style="margin:0" onsubmit="return confirm('Excluir este movimento?')">
                                    @csrf @method('DELETE')<button class="btn sm" title="Excluir">✕</button></form>
                            </div>
                        @endforeach
                    </details>
                @endif
            </div>
        @empty
            <p class="muted">Nenhum investimento ainda. Clique em <b>+ Investimento</b> para cadastrar sua Caixinha, Tesouro, CDB…</p>
        @endforelse
    </section>

    <section class="card">
        <h2 style="margin:0 0 4px; font-size:1.05rem">Aportes por mês</h2>
        <p class="small muted" style="margin:0 0 6px">Aportes menos resgates nos últimos 6 meses.</p>
        <div class="hist">
            @foreach ($history as $h)
                @php $height = max(0, $h->net) / $maxHist * 100; @endphp
                <div class="col" tabindex="0" data-tip="{{ ucfirst($h->month->locale('pt_BR')->translatedFormat('F Y')) }}: {{ brl($h->net) }}">
                    @if ($h->net)<span class="val" style="bottom: calc({{ $height }}% + 4px)">{{ brl($h->net, false) }}</span>@endif
                    <div class="bar" style="height: {{ $height }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="hist-labels">@foreach ($history as $h)<span>{{ $h->month->locale('pt_BR')->translatedFormat('M/y') }}</span>@endforeach</div>
    </section>
</div>
@endsection
