@extends('layouts.app')
@php
    $monthName = $d->month->locale('pt_BR')->translatedFormat('F');
    $label = ucfirst($d->month->locale('pt_BR')->translatedFormat('F \d\e Y'));
    $owing = $d->people->where('receivable', '>', 0)->count();
    $owed = $d->people->where('payable', '>', 0)->count();
    $maxSide = max(1, $d->people->max('receivable') ?? 0, $d->people->max('payable') ?? 0);
    $maxMonth = max(1, $d->upcoming->max('total'));
    $short = fn ($m) => $m->locale('pt_BR')->translatedFormat('M/y');
@endphp
@section('title', 'Painel · Financeiro')
@section('wide', true)

@push('head')
<style>
    .dash { display: grid; gap: 16px; }
    .dash-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .dash-head h1 { margin: 0 4px; }
    .dash-head .spacer { flex: 1; }
    .cols { display: grid; gap: 16px; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); align-items: start; }
    @media (max-width: 960px) { .cols { grid-template-columns: 1fr; } }
    .card .sub { color: var(--muted); font-size: .82rem; margin: -6px 0 12px; }

    /* Quem deve quem: barras divergentes (laranja = você deve, à esquerda; verde-água = te deve, à direita) */
    .who-grid { display: grid; grid-template-columns: minmax(110px, 150px) minmax(0, 1fr) 132px auto; align-items: center; gap: 10px 12px; }
    .who-axis { font-size: .72rem; color: var(--muted); display: grid; grid-template-columns: 1fr 1fr; }
    .who-axis span:first-child { text-align: right; padding-right: 8px; } .who-axis span:last-child { padding-left: 8px; }
    .who-row { display: contents; }
    .who-person { min-width: 0; }
    .who-gross { font-size: .72rem; color: var(--muted); display: flex; flex-direction: column; line-height: 1.3; }
    .who-name { display: block; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text); }
    .who-name:hover { color: var(--primary); }
    .div-bar { display: grid; grid-template-columns: 1fr 1fr; height: 22px; position: relative; }
    .div-bar::after { content: ''; position: absolute; left: 50%; top: -3px; bottom: -3px; width: 1px; background: var(--border); }
    .div-bar .neg, .div-bar .pos { display: flex; align-items: center; }
    .div-bar .neg { justify-content: flex-end; padding-right: 1px; } .div-bar .pos { padding-left: 1px; }
    .div-bar .neg span, .div-bar .pos span { height: 14px; min-width: 3px; }
    .div-bar .neg span { background: var(--s-owe); border-radius: 4px 0 0 4px; }
    .div-bar .pos span { background: var(--s-others); border-radius: 0 4px 4px 0; }
    .who-net { text-align: right; line-height: 1.2; }
    .who-net b { font-variant-numeric: tabular-nums; }
    .who-net small { display: block; color: var(--muted); font-size: .75rem; }
    .who-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .who-sep { grid-column: 1 / -1; height: 1px; background: var(--border); }
    @media (max-width: 640px) {
        .who-grid { grid-template-columns: 1fr; gap: 10px; }
        .who-axis-spacer { display: none; }
        .who-row { display: grid; grid-template-columns: 1fr auto; grid-template-areas: "person net" "bar bar" "actions actions"; gap: 6px 10px; }
        .who-person { grid-area: person; } .who-net { grid-area: net; } .div-bar { grid-area: bar; } .who-actions { grid-area: actions; justify-content: flex-start; }
        .who-gross { flex-direction: row; gap: 8px; }
    }

    /* Próximas faturas: colunas empilhadas */
    .months { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 8px; align-items: end; height: 190px; padding-top: 18px; border-bottom: 1px solid var(--border); }
    .month-col { display: flex; flex-direction: column; justify-content: flex-end; height: 100%; position: relative; color: inherit; border-radius: 4px; }
    .month-col:hover .stack, .month-col:focus-visible .stack { filter: brightness(1.08); }
    .month-col .total { position: absolute; left: 50%; transform: translateX(-50%); font-size: .72rem; font-weight: 650; white-space: nowrap; font-variant-numeric: tabular-nums; color: var(--text); }
    .stack { display: flex; flex-direction: column-reverse; gap: 2px; }
    .stack span { display: block; min-height: 2px; }
    .stack span:last-child { border-radius: 4px 4px 0 0; }
    .month-labels { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 8px; font-size: .75rem; color: var(--muted); text-align: center; margin-top: 6px; }
    .data-table { width: 100%; border-collapse: collapse; font-size: .82rem; margin-top: 8px; }
    .data-table th, .data-table td { padding: 4px 6px; border-bottom: 1px solid var(--border); text-align: right; white-space: nowrap; }
    .data-table th:first-child, .data-table td:first-child { text-align: left; }
</style>
@endpush

@section('content')
<div class="dash">
    <div class="dash-head">
        <a class="btn sm" href="{{ route('dashboard', ['mes' => $d->month->subMonth()->format('Y-m')]) }}" aria-label="Mês anterior">‹</a>
        <h1>{{ $label }}</h1>
        <a class="btn sm" href="{{ route('dashboard', ['mes' => $d->month->addMonth()->format('Y-m')]) }}" aria-label="Próximo mês">›</a>
        <span class="spacer"></span>
        @if ($d->reviewCount)
            <a class="btn sm" style="color:var(--warn)" href="{{ route('purchases.review') }}">⚠ {{ $d->reviewCount }} para revisar</a>
        @endif
        <a class="btn primary sm" href="{{ route('purchases.create', ['mes' => $d->month->format('Y-m')]) }}" data-modal>+ Compra</a>
    </div>

    @php
        $b = $d->budget;
        $pc = fn ($v) => $v === null ? '—' : number_format($v, 0, ',', '.').'%';
        $rules = [
            ['key' => 'ess', 'label' => 'Essenciais', 'hint' => 'moradia, mercado, contas, transporte', 'pct' => $b->pct->essential, 'limit' => 50, 'max' => true, 'value' => $b->essential],
            ['key' => 'life', 'label' => 'Estilo de vida', 'hint' => 'lazer, restaurante, compras, assinaturas', 'pct' => $b->pct->lifestyle, 'limit' => 30, 'max' => true, 'value' => $b->lifestyle],
            ['key' => 'inv', 'label' => 'Investimentos', 'hint' => 'reserva, aposentadoria, objetivos', 'pct' => $b->pct->invested, 'limit' => 20, 'max' => false, 'value' => $b->invested],
        ];
        $nextName = $b->next->locale('pt_BR')->translatedFormat('F');
        $c = $b->pct->committed;
            @endphp

    {{-- 1. Para onde vai o salário --}}
    <x-salary-card :b="$b" :title="'Seu salário em '.$monthName" />

    <div class="pgrid two">
        {{-- 2. Regra 50/30/20 --}}
        <section class="card pcard">
            <div class="pcard-head"><h2>Regra 50/30/20</h2></div>
            <div class="tiles three">
                @foreach ($rules as $r)
                    @php $ok = $r['pct'] === null ? null : ($r['max'] ? $r['pct'] <= $r['limit'] : $r['pct'] >= $r['limit']); @endphp
                    <div class="tile">
                        <span class="label" title="{{ $r['hint'] }}"><span class="sw seg-{{ $r['key'] }}" style="margin:0"></span>{{ $r['label'] }}</span>
                        <span class="value num">{{ $pc($r['pct']) }}</span>
                        <div class="mini-bar" aria-hidden="true">
                            <span class="seg-{{ $r['key'] }}" style="width: {{ min(100, max(0, $r['pct'] ?? 0)) }}%"></span>
                            <i style="left: {{ $r['limit'] }}%"></i>
                        </div>
                        <span class="hint {{ $ok === null ? '' : ($ok ? 'ok' : 'warn') }}">{{ $ok === null ? '' : ($ok ? '✓' : '⚠') }} meta {{ $r['max'] ? 'até' : 'mín.' }} {{ $r['limit'] }}%</span>
                    </div>
                @endforeach
            </div>
            @if ($b->unclassified > 0)
                <p class="pnote">{{ brl($b->unclassified) }} sem tipo · <a href="{{ route('invoices.show', $d->month->format('Y-m')) }}">classificar na fatura →</a></p>
            @endif
        </section>

        {{-- 3. Acertos e compromissos --}}
        <section class="card pcard">
            <div class="pcard-head"><h2>Acertos e compromissos</h2></div>
            <div class="tiles">
                <div class="tile"><span class="label"><span class="sw seg-others" style="margin:0"></span>Para receber</span>
                    <span class="value num">{{ brl($d->receivable) }}</span>
                    <span class="hint">{{ $owing }} {{ $owing === 1 ? 'pessoa' : 'pessoas' }}</span></div>
                <div class="tile"><span class="label"><span class="sw seg-owe" style="margin:0"></span>Para pagar</span>
                    <span class="value num">{{ brl($d->payable) }}</span>
                    <span class="hint">{{ $owed ? $owed.' '.($owed === 1 ? 'pessoa' : 'pessoas') : 'ninguém' }}</span></div>
                <div class="tile"><span class="label">Se todos acertarem</span>
                    <span class="value num" style="color: {{ $d->net > 0 ? 'var(--pos)' : ($d->net < 0 ? 'var(--neg)' : 'inherit') }}">{{ brl(abs($d->net)) }}</span>
                    <span class="hint">{{ $d->net > 0 ? 'a seu favor' : ($d->net < 0 ? 'contra você' : 'tudo zerado') }}</span></div>
                <div class="tile"><span class="label">Parcelas de {{ $nextName }}</span>
                    <span class="value num">{{ brl($b->committed) }}</span>
                    <div class="mini-bar" aria-hidden="true"><span class="seg-mine" style="width: {{ min(100, $c ?? 0) }}%"></span><i style="left: 30%"></i></div>
                    <span class="hint {{ $c === null ? '' : ($c <= 30 ? 'ok' : 'warn') }}">{{ $c === null ? 'limite 30% da renda' : ($c <= 30 ? '✓ ' : '⚠ ').$pc($c).' · limite 30%' }}</span></div>
            </div>
        </section>
    </div>

    <div class="pgrid two">
        {{-- Quem deve quem --}}
        <section class="card pcard">
            <div class="pcard-head"><h2>Quem deve quem</h2></div>
            @if ($d->people->isEmpty())
                <p class="muted">Ninguém te deve nada e você não deve a ninguém. 🎉</p>
            @else
            <div class="who-grid">
                <span class="who-axis-spacer"></span>
                <div class="who-axis"><span>← você deve</span><span>te deve →</span></div>
                <span class="who-axis-spacer"></span><span class="who-axis-spacer"></span>
                @foreach ($d->people as $pb)
                    @php $p = $pb->person; @endphp
                    <div class="who-row">
                    <div class="who-person">
                        <a class="who-name" href="{{ route('people.show', $p) }}" title="Ver extrato de {{ $p->name }}">{{ $p->name }}</a>
                        <div class="who-gross">
                            @if ($pb->receivable)<span>te deve {{ brl($pb->receivable) }}</span>@endif
                            @if ($pb->payable)<span>você deve {{ brl($pb->payable) }}</span>@endif
                        </div>
                    </div>
                    <div class="div-bar">
                        <div class="neg">@if ($pb->payable)<span style="width: {{ $pb->payable / $maxSide * 100 }}%" tabindex="0" data-tip="Você deve a {{ $p->name }}: {{ brl($pb->payable) }}"></span>@endif</div>
                        <div class="pos">@if ($pb->receivable)<span style="width: {{ $pb->receivable / $maxSide * 100 }}%" tabindex="0" data-tip="{{ $p->name }} te deve: {{ brl($pb->receivable) }}"></span>@endif</div>
                    </div>
                    <div class="who-net">
                        @if ($pb->net > 0)<b>{{ brl($pb->net) }}</b><small>{{ $p->name }} te paga</small>
                        @elseif ($pb->net < 0)<b>{{ brl(-$pb->net) }}</b><small>você paga</small>
                        @elseif ($pb->receivable)<b>R$ 0,00</b><small>empatado</small>
                        @else<span class="muted small">só parcelas futuras</span>@endif
                    </div>
                    <div class="who-actions">
                        @if ($pb->receivable || $pb->payable)
                            <a class="btn sm" href="{{ route('people.pay-form', $p) }}" data-modal>Acertar</a>
                        @endif
                        @if ($pb->receivable)
                            <a class="btn sm" href="{{ route('people.charge', $p) }}" data-modal title="Mensagem pronta para o WhatsApp">Cobrar</a>
                        @endif
                    </div>
                    </div>
                    @if (! $loop->last)<div class="who-sep"></div>@endif
                @endforeach
            </div>
            @endif
        </section>

        <div class="dash">
            {{-- Fatura do mês --}}
            @if ($d->invoice)
                <x-invoice-breakdown :totals="$d->invoice" :title="'Fatura de '.$monthName" :link="route('invoices.show', $d->month->format('Y-m'))" />
            @else
                <section class="card pcard"><div class="pcard-head"><h2>Fatura de {{ $monthName }}</h2></div><p class="muted">Nenhum lançamento nesta fatura ainda.</p></section>
            @endif

            {{-- 4. Próximas faturas --}}
            <section class="card pcard">
                <div class="pcard-head"><h2>Próximas faturas</h2></div>
                @if ($d->upcoming->sum('total') === 0)
                    <p class="muted">Nenhuma parcela futura. 🎉</p>
                @else
                <div class="legend-row" style="margin:0 0 10px">
                    <span><span class="sw" style="background:var(--s-mine)"></span>Minha parte</span>
                    <span><span class="sw" style="background:var(--s-owe)"></span>Eu devo a outros</span>
                    <span><span class="sw" style="background:var(--s-others)"></span>Parte dos outros</span>
                </div>
                <div class="months">
                    @foreach ($d->upcoming as $m)
                        @php $h = $m->total / $maxMonth * 100; @endphp
                        <a class="month-col" href="{{ route('invoices.show', $m->month->format('Y-m')) }}"
                           data-tip="{{ ucfirst($m->month->locale('pt_BR')->translatedFormat('F Y')) }}: {{ brl($m->total) }}&#10;Minha parte: {{ brl($m->mine) }}&#10;Eu devo a outros: {{ brl($m->payable) }}&#10;Parte dos outros: {{ brl($m->others) }}">
                            @if ($m->total)
                                <span class="total" style="bottom: calc({{ $h }}% + 4px)">{{ brl($m->total, false) }}</span>
                                <div class="stack" style="height: {{ $h }}%">
                                    @foreach (['mine' => $m->mine, 'owe' => $m->payable, 'others' => $m->others] as $key => $value)
                                        @if ($value)<span style="flex: {{ $value }}; background: var(--s-{{ $key }})"></span>@endif
                                    @endforeach
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
                <div class="month-labels">@foreach ($d->upcoming as $m)<span>{{ $short($m->month) }}</span>@endforeach</div>
                <details style="margin-top:10px">
                    <summary class="small">Ver em tabela</summary>
                    <table class="data-table">
                        <thead><tr><th>Mês</th><th>Total</th><th>Minha parte</th><th>Eu devo</th><th>Dos outros</th></tr></thead>
                        <tbody>@foreach ($d->upcoming as $m)<tr><td>{{ $short($m->month) }}</td><td>{{ brl($m->total, false) }}</td><td>{{ brl($m->mine, false) }}</td><td>{{ brl($m->payable, false) }}</td><td>{{ brl($m->others, false) }}</td></tr>@endforeach</tbody>
                    </table>
                </details>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
