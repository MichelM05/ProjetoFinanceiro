@php $editing = (bool) $investment; @endphp
<div class="modal-head">
    <h2>{{ $editing ? 'Editar investimento' : 'Novo investimento' }}</h2>
    <button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>
</div>
<form method="POST" action="{{ $editing ? route('investments.update', $investment) : route('investments.store') }}">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="form-errors"></div>
    <div class="fields">
        <div class="field"><label for="inv-name">Nome</label>
            <input id="inv-name" name="name" value="{{ $investment->name ?? '' }}" required maxlength="255" placeholder="Ex.: Caixinha Nubank, Tesouro Selic" autofocus></div>
        <div class="field"><label for="inv-type">Tipo</label>
            <select id="inv-type" name="type" required>
                @foreach (\App\Models\Investment::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($investment->type ?? 'caixinha') === $key)>{{ $label }}</option>
                @endforeach
            </select></div>
    </div>
    @unless ($editing)
        <div class="field"><label for="inv-balance">Quanto já tem aplicado hoje <span class="muted small">(opcional)</span></label>
            <input id="inv-balance" name="balance" inputmode="numeric" data-money placeholder="0,00">
            <p class="small muted" style="margin:4px 0 0">Vira o saldo inicial; não conta como aporte deste mês.</p></div>
    @endunless
    <div class="field"><label for="inv-notes">Observação <span class="muted small">(opcional)</span></label>
        <textarea id="inv-notes" name="notes" rows="2" placeholder="Ex.: reserva de emergência, rende 100% do CDI">{{ $investment->notes ?? '' }}</textarea></div>
    <div class="modal-actions">
        <button type="button" class="btn" data-close>Cancelar</button>
        <button class="btn primary">{{ $editing ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
@if ($editing)
    <form method="POST" action="{{ route('investments.destroy', $investment) }}" data-confirm="Excluir &quot;{{ $investment->name }}&quot; e todo o histórico de aportes?" style="margin-top:12px">
        @csrf @method('DELETE')
        <div class="form-errors"></div>
        <button class="btn danger sm">Excluir investimento</button>
    </form>
@endif
