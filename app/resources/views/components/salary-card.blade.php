@props(['b', 'title'])
{{-- Para onde vai o salário do mês: renda, gastos, investido e sobra. --}}
@php
    $pc = fn ($v) => $v === null ? '' : number_format($v, 0, ',', '.').'%';
    $mes = $b->month->format('Y-m');
    $base = max($b->income, $b->spent + max(0, $b->invested), 1);
    $segments = collect([
        ['key' => 'ess', 'label' => 'Essenciais', 'value' => $b->essential],
        ['key' => 'life', 'label' => 'Estilo de vida', 'value' => $b->lifestyle],
        ['key' => 'none', 'label' => 'Sem tipo', 'value' => $b->unclassified],
        ['key' => 'inv', 'label' => 'Investido', 'value' => max(0, $b->invested)],
        ['key' => 'left', 'label' => 'Sobra', 'value' => max(0, $b->left)],
    ])->filter(fn ($s) => $s['value'] > 0);
    $firstIncome = $b->incomes->first();
@endphp
<section class="card pcard">
    <div class="pcard-head">
        <h2>{{ $title }}</h2>
        @if ($b->incomes->count() === 1)
            <a class="btn sm" href="{{ route('incomes.edit', ['income' => $firstIncome, 'mes' => $mes]) }}" data-modal>Editar renda</a>
        @endif
        <a class="btn sm" href="{{ route('incomes.create', ['mes' => $mes]) }}" data-modal>+ Renda</a>
    </div>

    <div class="tiles">
        <div class="tile"><span class="label">Renda</span><span class="value num">{{ $b->income ? brl($b->income) : '—' }}</span>
            @if ($b->incomes->count() > 1)
                <span class="hint">@foreach ($b->incomes as $inc)<a href="{{ route('incomes.edit', ['income' => $inc, 'mes' => $mes]) }}" data-modal>{{ $inc->description }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach</span>
            @endif</div>
        <div class="tile"><span class="label" title="Sua parte das compras + o que você deve a outros. O que os outros te devem não entra.">Gastos</span><span class="value num">{{ brl($b->spent) }}</span>
            @if ($b->income)<span class="hint">{{ $pc($b->pct->spent) }} da renda</span>@endif</div>
        <div class="tile"><span class="label">Investido</span><span class="value num">{{ brl($b->invested) }}</span>
            @if ($b->income)<span class="hint">{{ $pc($b->pct->invested) }} da renda</span>@endif</div>
        <div class="tile"><span class="label">{{ $b->left >= 0 ? 'Vai sobrar' : 'Vai faltar' }}</span>
            <span class="value num" style="color: {{ ! $b->income ? 'inherit' : ($b->left >= 0 ? 'var(--pos)' : 'var(--neg)') }}">{{ $b->income ? brl(abs($b->left)) : '—' }}</span>
            @if ($b->income)<span class="hint">{{ $pc(abs($b->pct->left)) }} da renda</span>@endif</div>
    </div>

    @if ($b->income)
        <div class="pbar" role="img" aria-label="Divisão da renda: {{ $segments->map(fn ($s) => $s['label'].' '.brl($s['value']))->implode(', ') }}">
            @foreach ($segments as $s)
                <span class="seg-{{ $s['key'] }}" style="width: {{ $s['value'] / $base * 100 }}%" tabindex="0"
                      data-tip="{{ $s['label'] }}: {{ brl($s['value']) }} ({{ $pc($s['value'] / $b->income * 100) }} da renda)"></span>
            @endforeach
        </div>
        <div class="legend-row">
            @foreach ($segments as $s)
                <span><span class="sw seg-{{ $s['key'] }}"></span>{{ $s['label'] }} <b>{{ $pc($s['value'] / $b->income * 100) }}</b></span>
            @endforeach
        </div>
    @else
        <p class="pnote">Cadastre seu salário em <b>+ Renda</b> para ver quanto vai sobrar.</p>
    @endif
</section>
