@extends('layouts.app')
@php
    $label = ucfirst($month->locale('pt_BR')->translatedFormat('F Y'));
    $people = $rows->flatMap(fn ($r) => $r->debts->pluck('person'))->unique('id')->sortBy('name');
    $typeLabels = ['minha' => 'Minha', 'dividida' => 'Dividida', 'outros' => 'De outros', 'devo' => 'Eu devo'];
@endphp
@section('title', "Fatura {$label} · Financeiro")
@section('wide', true)

@push('head')
<style>
    .toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; }
    .toolbar h1 { margin: 0 6px; min-width: 150px; text-align: center; }
    .toolbar .spacer { flex: 1; }
    .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px; margin-bottom: 12px; }
    .summary .card { padding: 10px 12px; }
    .summary .label { font-size: .75rem; color: var(--muted); }
    .summary .value { font-weight: 650; font-size: 1.05rem; }
    .filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
    .filters input, .filters select { width: auto; padding: 6px 10px; font-size: .88rem; }
    .filters input[type=search] { flex: 1; min-width: 160px; }

    .sheet-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: auto; max-height: calc(100vh - 150px); }
    table.sheet { border-collapse: separate; border-spacing: 0; width: 100%; font-size: .86rem; }
    .sheet th, .sheet td { padding: 6px 8px; border-bottom: 1px solid var(--border); border-right: 1px solid var(--border); white-space: nowrap; vertical-align: middle; }
    .sheet th:last-child, .sheet td:last-child { border-right: 0; }
    .sheet thead th { position: sticky; top: 0; z-index: 2; background: var(--surface-2); text-align: left; font-size: .75rem; text-transform: uppercase; letter-spacing: .02em; color: var(--muted); cursor: pointer; user-select: none; }
    .rec-link { display: inline-block; min-width: 56px; padding: 2px 6px; border-radius: 6px; border: 1px dashed var(--border); color: var(--text); }
    .rec-link:hover { border-color: var(--primary); color: var(--primary); }
    .sheet thead th.sorted-asc::after { content: ' ▲'; } .sheet thead th.sorted-desc::after { content: ' ▼'; }
    .sheet tfoot td { position: sticky; bottom: 0; background: var(--surface-2); font-weight: 650; border-top: 2px solid var(--border); }
    .sheet .r { text-align: right; font-variant-numeric: tabular-nums; }
    .sheet .c { text-align: center; }
    .sheet td.desc { min-width: 150px; max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
    /* Data e descrição ficam fixas ao rolar para o lado */
    .sheet tr > :nth-child(1) { position: sticky; left: 0; z-index: 1; width: 78px; min-width: 78px; }
    .sheet tr > :nth-child(2) { position: sticky; left: 78px; z-index: 1; box-shadow: 2px 0 0 var(--border); }
    .sheet thead tr > :nth-child(-n+2) { z-index: 3; }
    .sheet tbody td:nth-child(-n+2), .sheet tfoot td:first-child { background: var(--surface); }
    .sheet tfoot td:first-child { background: var(--surface-2); }
    .sheet tr.t-devo td:nth-child(-n+2) { background: color-mix(in srgb, var(--s-owe) 7%, var(--surface)); }
    .sheet td.desc a { color: var(--text); font-weight: 550; }
    .sheet td.desc a:hover { color: var(--primary); text-decoration: underline; }
    .sheet td.obs { max-width: 200px; overflow: hidden; text-overflow: ellipsis; color: var(--muted); }
    .sheet tbody tr:hover td { background: var(--surface-2); }
    .sheet tbody tr td:first-child { border-left: 4px solid transparent; }
    .sheet tr.t-dividida td:first-child { border-image: linear-gradient(var(--s-mine) 50%, var(--s-others) 50%) 1; }
    .sheet tr.t-outros td:first-child { border-left-color: var(--s-others); }
    .sheet tr.t-devo td:first-child { border-left-color: var(--s-owe); }
    .sheet tr.t-devo td { background: color-mix(in srgb, var(--s-owe) 7%, transparent); }
    .sheet .zero { color: var(--muted); }
    .who { display: flex; gap: 4px; flex-wrap: nowrap; align-items: center; }
    .who form { margin: 0; }
    .who button.chip { border: 0; cursor: pointer; font: inherit; font-size: .75rem; font-weight: 550; }
    .who button.chip:hover { outline: 1px solid currentColor; }
    .st { font-size: .75rem; font-weight: 600; padding: 1px 8px; border-radius: 999px; }
    .st.pendente, .st.a-pagar { background: var(--warn-bg); color: var(--warn); }
    .st.parcial { background: var(--info-bg); color: var(--info); }
    .st.recebido, .st.pago { background: var(--pos-bg); color: var(--pos); }
    .legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: .78rem; color: var(--muted); margin: 8px 2px 0; }
    .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 4px; vertical-align: -1px; }

    table.balances { border-collapse: collapse; width: 100%; font-size: .88rem; }
    .balances th, .balances td { padding: 8px 12px; border-bottom: 1px solid var(--border); white-space: nowrap; }
    .balances th { text-align: left; font-size: .75rem; text-transform: uppercase; color: var(--muted); background: var(--surface-2); }
    .balances tr:last-child td { border-bottom: 0; }
    .balances tfoot td { font-weight: 650; background: var(--surface-2); }
</style>
@endpush

@section('content')
<div class="toolbar">
    <a class="btn sm" href="{{ route('invoices.show', $month->subMonth()->format('Y-m')) }}" aria-label="Mês anterior">‹</a>
    <h1>{{ $label }}</h1>
    <a class="btn sm" href="{{ route('invoices.show', $month->addMonth()->format('Y-m')) }}" aria-label="Próximo mês">›</a>
    <a class="btn sm" href="{{ route('invoices.index') }}">Todas as faturas</a>
    <span class="spacer"></span>
    @if ($reviewCount = \App\Models\Purchase::where('needs_review', true)->count())
        <a class="btn sm" style="color:var(--warn)" href="{{ route('purchases.review') }}">⚠ {{ $reviewCount }} para revisar</a>
    @endif
    <a class="btn primary sm" href="{{ route('purchases.create', ['mes' => $month->format('Y-m')]) }}" data-modal>+ Compra</a>
</div>

@if ($totals)
<div style="margin-bottom:12px">
    <x-invoice-breakdown :totals="$totals" :budget="$budget" :title="'Resumo de '.$month->locale('pt_BR')->translatedFormat('F')" />
</div>
@endif

@if ($rows->isEmpty())
    <div class="card empty">Nenhum lançamento nesta fatura. <a href="{{ route('purchases.create', ['mes' => $month->format('Y-m')]) }}" data-modal>Lançar uma compra</a></div>
@else
<div class="filters" id="filters">
    <input type="search" id="f-text" placeholder="Buscar descrição ou observação…" aria-label="Buscar">
    <select id="f-person" aria-label="Pessoa">
        <option value="">Todas as pessoas</option>
        @foreach ($people as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
    </select>
    <select id="f-type" aria-label="Tipo">
        <option value="">Todos os tipos</option>
        @foreach ($typeLabels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
    </select>
    <select id="f-status" aria-label="Status">
        <option value="">Todos os status</option>
        <option value="aberto">Em aberto (pendente/parcial/a pagar)</option>
        <option value="pendente">Pendente</option><option value="parcial">Parcial</option>
        <option value="recebido">Recebido</option><option value="a-pagar">A pagar</option><option value="pago">Pago</option>
    </select>
</div>

<div class="sheet-wrap">
<table class="sheet" id="sheet">
    <thead>
        <tr>
            <th data-sort="date" class="sorted-desc" title="Clique para inverter a ordem">Data</th>
            <th data-sort="text">Descrição</th>
            <th class="c">Parcela</th>
            <th class="r" data-sort="value">Valor</th>
            <th title="Clique no nome para marcar como pago">Quem</th>
            <th class="c">Pes.</th>
            <th class="r">P/ Pessoa</th>
            <th class="r" data-sort="owed">A receber</th>
            <th class="r">Recebido</th>
            <th class="r" data-sort="remaining">Falta</th>
            <th data-sort="status">Status</th>
            <th>Observação</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    @foreach ($rows as $row)
        @php
            $p = $row->purchase;
            $owed = $row->type === 'devo' ? 0 : $row->amount;
            $received = $row->type === 'devo' ? 0 : $row->paid;
            $remaining = $row->type === 'devo' ? 0 : $row->remaining;
        @endphp
        <tr class="t-{{ $row->type }}"
            data-type="{{ $row->type }}" data-status="{{ str_replace(' ', '-', $row->status) }}"
            data-people=",{{ $row->debts->pluck('person_id')->implode(',') }},"
            data-text="{{ mb_strtolower($p->description.' '.$p->notes.' '.$row->debts->pluck('person.name')->implode(' ')) }}"
            data-date="{{ $p->purchase_date->format('Ymd') }}" data-value="{{ $row->item->amount }}"
            data-owed="{{ $owed }}" data-received="{{ $received }}" data-remaining="{{ $remaining }}"
            data-payable="{{ $row->type === 'devo' ? $row->remaining : 0 }}">
            <td>{{ $p->purchase_date->format('d/m/y') }}</td>
            <td class="desc" title="{{ $p->description }}">
                <a href="{{ route('purchases.edit', $p) }}" data-modal>{{ $p->description }}</a>
                @if ($p->needs_review)<span title="{{ $p->review_note }}">⚠</span>@endif
            </td>
            <td class="c">{{ $row->item->installmentLabel() }}</td>
            <td class="r">{{ brl($row->item->amount, false) }}</td>
            <td>
                <div class="who">
                    @foreach ($row->debts as $debt)
                        @php $paidDebt = $debt->remaining() <= 0; @endphp
                        <form method="POST" action="{{ $paidDebt ? route('debts.unsettle', $debt) : route('debts.settle', $debt) }}"
                              @if ($paidDebt) onsubmit="return confirm('Desfazer o pagamento de {{ e($debt->person->name) }}?')" @endif>
                            @csrf @if ($paidDebt) @method('DELETE') @endif
                            <button class="chip {{ $row->type === 'devo' ? ($paidDebt ? 'pago' : 'devo') : $debt->status() }}"
                                    title="{{ $paidDebt ? 'Pago. Clique para desfazer' : ($row->type === 'devo' ? 'Clique quando você pagar' : 'Clique quando receber').' '.brl($debt->remaining()) }}">
                                {{ $row->type === 'devo' ? '→ ' : '' }}{{ $debt->person->name }}{{ $paidDebt ? ' ✓' : '' }}
                            </button>
                        </form>
                    @endforeach
                    @if ($row->self && $row->type !== 'minha')<span class="chip">Eu</span>@endif
                    @if ($row->type === 'minha')<span class="zero small">—</span>@endif
                </div>
            </td>
            <td class="c">{{ $row->people_count ?: '' }}</td>
            <td class="r">{{ $row->per_person !== null ? brl($row->per_person, false) : ($row->type !== 'minha' ? 'vários' : '') }}</td>
            <td class="r">{{ $owed ? brl($owed, false) : '' }}</td>
            <td class="r">
                <a href="{{ route('items.received.form', $row->item) }}" data-modal class="rec-link"
                   title="{{ $row->type === 'devo' ? 'Informar quanto você já pagou' : 'Informar quanto já recebeu' }}">
                    @if ($row->type === 'devo'){{ $row->paid ? 'pago '.brl($row->paid, false) : '+ pago' }}@else{{ $received ? brl($received, false) : '+ valor' }}@endif
                </a>
            </td>
            <td class="r {{ $remaining ? 'neg' : '' }}">{{ $remaining ? brl($remaining, false) : '' }}</td>
            <td>@if ($row->status)<span class="st {{ str_replace(' ', '-', $row->status) }}">{{ ucfirst($row->status) }}</span>@endif</td>
            <td class="obs" title="{{ $p->notes }}">
                @if ($p->fundingSource)<span class="chip">{{ $p->fundingSource->name }}</span>@endif
                {{ $p->notes }}
            </td>
            <td>
                @if ($row->type !== 'minha' && $row->remaining > 0 && $row->debts->count() > 1)
                    <form method="POST" action="{{ route('items.settle', $row->item) }}" style="margin:0">@csrf
                        <button class="btn sm" title="Marcar todos desta linha como pagos">✓</button></form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>Total</td><td><span id="t-count">{{ $rows->count() }}</span> linhas</td><td></td>
            <td class="r" id="t-value"></td>
            <td colspan="3"></td>
            <td class="r" id="t-owed"></td>
            <td class="r" id="t-received"></td>
            <td class="r" id="t-remaining"></td>
            <td colspan="3" id="t-payable" class="small"></td>
        </tr>
    </tfoot>
</table>
</div>
<div class="legend">
    <span><i style="background:transparent;border:1px solid var(--border)"></i>Sem cor = gasto meu</span>
    <span><i style="background:linear-gradient(var(--s-mine) 50%, var(--s-others) 50%)"></i>Dividido (eu + outros)</span>
    <span><i style="background:var(--s-others)"></i>De outra(s) pessoa(s)</span>
    <span><i style="background:var(--s-owe)"></i>Eu preciso pagar</span>
    <span>Clique no nome para marcar como pago; clique de novo para desfazer.</span>
</div>
@endif

<h2>Saldo por pessoa <span class="muted small">(tudo em aberto até {{ $label }}, todas as faturas)</span></h2>
<div class="sheet-wrap" style="max-height:none">
<table class="balances">
    <thead><tr><th>Pessoa</th><th class="r">Te deve</th><th class="r">Você deve</th><th class="r">Saldo</th><th class="r">Parcelas futuras</th></tr></thead>
    <tbody>
    @forelse ($balances as $b)
        <tr>
            <td><a href="{{ route('people.show', $b->person) }}">{{ $b->person->name }}</a></td>
            <td class="r num">{{ $b->receivable ? brl($b->receivable) : '—' }}</td>
            <td class="r num">{{ $b->payable ? brl($b->payable) : '—' }}</td>
            <td class="r num" style="font-weight:650">
                @if ($b->net > 0)<span class="pos">{{ brl($b->net) }} a receber</span>
                @elseif ($b->net < 0)<span class="neg">{{ brl(-$b->net) }} a pagar</span>
                @else<span class="muted">quitado</span>@endif
            </td>
            <td class="r num muted">
                @if ($b->receivable_future)+{{ brl($b->receivable_future) }}@endif
                @if ($b->payable_future) −{{ brl($b->payable_future) }}@endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Ninguém te deve nada.</td></tr>
    @endforelse
    </tbody>
    @if ($balances->isNotEmpty())
    <tfoot><tr>
        <td>Total</td>
        <td class="r num">{{ brl($balances->sum('receivable')) }}</td>
        <td class="r num">{{ brl($balances->sum('payable')) }}</td>
        <td class="r num">{{ brl($balances->sum('net')) }}</td>
        <td class="r num muted">+{{ brl($balances->sum('receivable_future')) }}</td>
    </tr></tfoot>
    @endif
</table>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const table = document.getElementById('sheet');
    if (!table) return;
    const tbody = table.tBodies[0];
    const rows = [...tbody.rows];
    const $ = (id) => document.getElementById(id);
    const fmt = (c) => (c / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const KEY = 'fatura-filtros';

    function apply() {
        const text = $('f-text').value.trim().toLowerCase();
        const person = $('f-person').value, type = $('f-type').value, status = $('f-status').value;
        const sum = { value: 0, owed: 0, received: 0, remaining: 0, payable: 0 };
        let count = 0;
        rows.forEach(r => {
            const d = r.dataset;
            const show = (!text || d.text.includes(text))
                && (!person || d.people.includes(`,${person},`))
                && (!type || d.type === type)
                && (!status || (status === 'aberto' ? ['pendente', 'parcial', 'a-pagar'].includes(d.status) : d.status === status));
            r.hidden = !show;
            if (show) { count++; for (const k in sum) sum[k] += Number(d[k]); }
        });
        $('t-count').textContent = count;
        $('t-value').textContent = fmt(sum.value);
        $('t-owed').textContent = fmt(sum.owed);
        $('t-received').textContent = fmt(sum.received);
        $('t-remaining').textContent = fmt(sum.remaining);
        $('t-payable').textContent = sum.payable ? `Eu devo: R$ ${fmt(sum.payable)}` : '';
        try { localStorage.setItem(KEY, JSON.stringify({ person, type, status })); } catch (e) {}
    }

    try {
        const saved = JSON.parse(localStorage.getItem(KEY) || '{}');
        for (const [k, v] of Object.entries(saved)) { const el = $('f-' + k); if (el && [...el.options].some(o => o.value === v)) el.value = v; }
    } catch (e) {}

    document.getElementById('filters').addEventListener('input', apply);

    // Ordenar clicando no cabeçalho
    table.tHead.querySelectorAll('th[data-sort]').forEach(th => th.addEventListener('click', () => {
        // 1º clique numa coluna nova: crescente; clicando de novo, inverte
        const key = th.dataset.sort, asc = !th.classList.contains('sorted-asc');
        table.tHead.querySelectorAll('th').forEach(h => h.classList.remove('sorted-asc', 'sorted-desc'));
        th.classList.add(asc ? 'sorted-asc' : 'sorted-desc');
        const val = (r) => ['text', 'status'].includes(key) ? r.dataset[key] : Number(r.dataset[key]);
        const cmp = (x, y) => (x > y ? 1 : x < y ? -1 : 0);
        // Empate: data e depois descrição, para a ordem ser sempre a mesma
        rows.sort((a, b) => (cmp(val(a), val(b)) || cmp(+a.dataset.date, +b.dataset.date) || a.dataset.text.localeCompare(b.dataset.text, 'pt-BR')) * (asc ? 1 : -1))
            .forEach(r => tbody.appendChild(r));
    }));

    apply();
})();
</script>
@endpush
