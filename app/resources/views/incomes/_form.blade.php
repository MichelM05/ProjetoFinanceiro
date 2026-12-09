@php
    $editing = (bool) $income;
    $recurring = $editing ? $income->recurring : true;
    $monthName = ucfirst($month->locale('pt_BR')->translatedFormat('F/Y'));
    // Ao editar uma renda recorrente que já existia antes deste mês, a mudança vale daqui pra frente
    $splitsHistory = $editing && $income->recurring && $month->gt($income->start_month);
@endphp
<div class="modal-head">
    <h2>{{ $editing ? 'Editar renda' : 'Nova renda' }}</h2>
    <button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>
</div>

<form method="POST" action="{{ $editing ? route('incomes.update', $income) : route('incomes.store') }}" data-init="initIncomeForm">
    @csrf @if ($editing) @method('PUT') @endif
    <input type="hidden" name="mes" value="{{ $month->format('Y-m') }}">
    @if ($splitsHistory)<input type="hidden" name="from" value="{{ $month->format('Y-m') }}">@endif
    <div class="form-errors"></div>

    <div class="fields">
        <div class="field"><label for="inc-desc">Descrição</label>
            <input id="inc-desc" name="description" value="{{ $income->description ?? 'Salário' }}" required maxlength="255" list="income-names">
            <datalist id="income-names"><option value="Salário"><option value="13º salário"><option value="Férias"><option value="Freela"><option value="Vale-alimentação"></datalist></div>
        <div class="field"><label for="inc-amount">Valor (R$)</label>
            <input id="inc-amount" name="amount" value="{{ $editing ? brl($income->amount, false) : '' }}" required inputmode="numeric" data-money placeholder="0,00" @unless ($editing) autofocus @endunless></div>
    </div>

    <label class="check-line" style="margin:0 0 12px">
        <input type="hidden" name="recurring" value="0">
        <input type="checkbox" name="recurring" value="1" @checked($recurring)>
        <span>Recebo todo mês <span class="muted small">(salário; desmarque para algo só deste mês, como 13º)</span></span>
    </label>

    <div class="fields">
        <div class="field"><label for="inc-start" data-start-label>{{ $recurring ? 'A partir de' : 'Mês' }}</label>
            <input id="inc-start" name="start_month" type="month" value="{{ ($editing ? $income->start_month : $month)->format('Y-m') }}" required
                   @if ($splitsHistory) readonly title="O início não muda; a alteração vale a partir de {{ $monthName }}" @endif></div>
        <div class="field" data-recurring-only @unless ($recurring) hidden @endunless><label for="inc-end">Até <span class="muted small">(vazio = sem fim)</span></label>
            <input id="inc-end" name="end_month" type="month" value="{{ $income?->end_month?->format('Y-m') }}"></div>
    </div>
    @if ($splitsHistory)
        <p class="small muted" style="margin-top:-6px">A alteração vale a partir de <b>{{ $monthName }}</b>. Os meses anteriores continuam com o valor de antes.</p>
    @endif

    <div class="modal-actions">
        <button type="button" class="btn" data-close>Cancelar</button>
        <button class="btn primary">{{ $editing ? 'Salvar' : 'Adicionar' }}</button>
    </div>
</form>

@if ($editing)
    <form method="POST" action="{{ route('incomes.destroy', $income) }}" style="margin-top:12px"
          data-confirm="{{ $splitsHistory ? "Parar de contar \"{$income->description}\" a partir de {$monthName}?" : "Excluir \"{$income->description}\"?" }}">
        @csrf @method('DELETE')
        <input type="hidden" name="mes" value="{{ $month->format('Y-m') }}">
        @if ($splitsHistory)<input type="hidden" name="from" value="{{ $month->format('Y-m') }}">@endif
        <div class="form-errors"></div>
        <button class="btn danger sm">{{ $splitsHistory ? "Parar a partir de {$monthName}" : 'Excluir' }}</button>
    </form>
@endif
