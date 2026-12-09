@php
    $titles = ['deposit' => 'Aporte', 'withdraw' => 'Resgate', 'balance' => 'Atualizar saldo'];
@endphp
<div class="modal-head">
    <h2>{{ $titles[$mode] }} · {{ $investment->name }}</h2>
    <button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>
</div>
<p class="muted" style="margin-top:-6px">Saldo hoje: <b>{{ brl($investment->balance()) }}</b></p>
<form method="POST" action="{{ route('investments.movements.store', $investment) }}">
    @csrf
    <input type="hidden" name="mode" value="{{ $mode }}">
    <div class="form-errors"></div>
    <div class="fields">
        <div class="field"><label for="mv-amount">{{ $mode === 'balance' ? 'Saldo que aparece no app do banco' : 'Valor' }}</label>
            <input id="mv-amount" name="amount" required inputmode="numeric" data-money placeholder="0,00" autofocus
                   @if ($mode === 'balance') value="{{ brl($investment->balance(), false) }}" @endif></div>
        <div class="field"><label for="mv-date">{{ $mode === 'balance' ? 'Em' : 'Data' }}</label>
            <input id="mv-date" name="moved_on" type="date" value="{{ now()->format('Y-m-d') }}" required></div>
    </div>
    @if ($mode === 'balance')
        <p class="small muted">Use para registrar os rendimentos: a diferença entre o saldo e o que você aportou aparece como rendimento.</p>
    @else
        <div class="field"><label for="mv-notes">Observação <span class="muted small">(opcional)</span></label>
            <input id="mv-notes" name="notes" maxlength="2000"></div>
    @endif
    <div class="modal-actions">
        <button type="button" class="btn" data-close>Cancelar</button>
        <button class="btn primary">Salvar</button>
    </div>
</form>
