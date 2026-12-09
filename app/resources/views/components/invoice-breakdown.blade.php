@props(['totals', 'title', 'link' => null, 'budget' => null])
{{-- Resumo da fatura: tiles + barra (azul = minha parte, laranja = eu devo, verde-água = dos outros). Com $budget, mostra também quanto vai sobrar da renda. --}}
@php
    $total = max($totals->total, 1);
    $pc = fn ($v) => number_format($v / $total * 100, 0, ',', '.').'%';
    $parts = collect([
        ['key' => 'mine', 'label' => 'Minha parte', 'value' => $totals->mine],
        ['key' => 'owe', 'label' => 'Eu devo', 'value' => $totals->payable],
        ['key' => 'others', 'label' => 'Dos outros', 'value' => $totals->others],
    ])->filter(fn ($p) => $p['value'] > 0);
@endphp
<section class="card pcard">
    <div class="pcard-head">
        <h2>{{ $title }}</h2>
        @if ($link)<a class="btn sm" href="{{ $link }}">Abrir fatura →</a>@endif
        @if ($budget && ! $budget->income)<a class="btn sm" href="{{ route('incomes.create', ['mes' => $budget->month->format('Y-m')]) }}" data-modal>+ Renda</a>@endif
    </div>

    <div class="tiles {{ $budget ? '' : 'three' }}">
        <div class="tile"><span class="label">Total da fatura</span><span class="value num">{{ brl($totals->total) }}</span>
            <span class="hint">{{ $totals->count }} lançamento(s)</span></div>
        <div class="tile"><span class="label"><span class="sw seg-mine" style="margin:0"></span>Minha parte</span>
            <span class="value num">{{ brl($totals->mine + $totals->payable) }}</span>
            <span class="hint">{{ $totals->payable ? 'inclui '.brl($totals->payable).' que devo' : $pc($totals->mine).' da fatura' }}</span></div>
        <div class="tile"><span class="label"><span class="sw seg-others" style="margin:0"></span>Falta receber</span>
            <span class="value num">{{ brl($totals->pending) }}</span>
            <span class="hint">{{ $totals->others ? ($totals->pending ? 'de '.brl($totals->others) : 'todos pagaram ✓') : 'nada a receber' }}</span></div>
        @if ($budget)
            <div class="tile"><span class="label">{{ $budget->left >= 0 ? 'Vai sobrar' : 'Vai faltar' }}</span>
                @if ($budget->income)
                    <span class="value num" style="color: {{ $budget->left >= 0 ? 'var(--pos)' : 'var(--neg)' }}">{{ brl(abs($budget->left)) }}</span>
                    <span class="hint">{{ number_format(abs($budget->pct->left), 0, ',', '.') }}% da renda</span>
                @else
                    <span class="value num">—</span><span class="hint">cadastre a renda</span>
                @endif
            </div>
        @endif
    </div>

    <div class="pbar thin" role="img" aria-label="Composição da fatura: {{ $parts->map(fn ($p) => $p['label'].' '.brl($p['value']))->implode(', ') }}">
        @foreach ($parts as $p)
            <span class="seg-{{ $p['key'] }}" style="flex: {{ $p['value'] }}" tabindex="0" data-tip="{{ $p['label'] }}: {{ brl($p['value']) }} ({{ $pc($p['value']) }})"></span>
        @endforeach
    </div>
    <div class="legend-row">
        @foreach ($parts as $p)
            <span><span class="sw seg-{{ $p['key'] }}"></span>{{ $p['label'] }} <b>{{ brl($p['value']) }}</b></span>
        @endforeach
    </div>
</section>
