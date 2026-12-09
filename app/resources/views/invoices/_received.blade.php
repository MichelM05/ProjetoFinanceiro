<div class="modal-head">
    <h2>{{ $owe ? 'Valor pago' : 'Valor recebido' }}</h2>
    <button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>
</div>
<p class="muted" style="margin-top:-6px">
    {{ $item->purchase->description }}@if ($item->installmentLabel()) · parcela {{ $item->installmentLabel() }}@endif · {{ brl($item->amount) }}
</p>

<form method="POST" action="{{ route('items.received', $item) }}" data-init="initReceivedForm">
    @csrf @method('PUT')
    <div class="form-errors"></div>

    @foreach ($debts as $debt)
        <div class="field">
            <label for="rec-{{ $debt->id }}">
                {{ $owe ? 'Você já pagou para '.$debt->person->name : $debt->person->name }}
                <span class="muted small">({{ $owe ? 'você deve' : 'deve' }} {{ brl($debt->amount) }})</span>
            </label>
            <div style="display:flex; gap:8px">
                <input id="rec-{{ $debt->id }}" name="received[{{ $debt->id }}]" value="{{ $debt->paid() ? brl($debt->paid(), false) : '' }}"
                       inputmode="numeric" data-money placeholder="0,00" @if ($loop->first) autofocus @endif>
                <button type="button" class="btn sm" style="white-space:nowrap" data-fill="#rec-{{ $debt->id }}" data-value="{{ brl($debt->amount, false) }}">Tudo</button>
            </div>
        </div>
    @endforeach

    @if (! $owe && $room > 0)
        <fieldset class="extra-pay">
            <legend>{{ $debts->isEmpty() ? 'Alguém te pagou uma parte?' : 'Outra pessoa pagou uma parte?' }}</legend>
            <p class="small muted" style="margin:0 0 8px">Vale só para esta parcela. Sua parte hoje: {{ brl($room) }}.</p>
            <script type="application/json" data-people>@json($people)</script>
            <div class="fields">
                <div class="field">
                    <label>Quem pagou</label>
                    <div class="picker" data-picker="single" data-exclude-me
                         data-store-url="{{ route('people.store') }}" data-update-url="{{ route('people.update', '__ID__') }}">
                        <input type="hidden" name="extra_person_id" data-single value="">
                        <div class="combo">
                            <input class="combo-input" placeholder="Escolha ou digite um nome…" autocomplete="off" aria-label="Quem pagou">
                            <div class="combo-list" hidden></div>
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label for="extra-amount">Valor</label>
                    <div style="display:flex; gap:8px">
                        <input id="extra-amount" name="extra_amount" inputmode="numeric" data-money placeholder="0,00" @if ($debts->isEmpty()) autofocus @endif>
                        <button type="button" class="btn sm" style="white-space:nowrap" data-fill="#extra-amount" data-value="{{ brl($room, false) }}">Tudo</button>
                    </div>
                </div>
            </div>
        </fieldset>
    @endif

    <div class="field"><label for="rec-date">{{ $owe ? 'Pago em' : 'Recebido em' }}</label>
        <input id="rec-date" name="paid_on" type="date" value="{{ now()->format('Y-m-d') }}" required></div>
    @if ($debts->isNotEmpty())
        <p class="small muted">Deixe vazio ou 0,00 para "nada ainda". Diminuir o valor desfaz o que foi registrado a mais.</p>
    @endif

    <div class="modal-actions">
        <button type="button" class="btn" data-close>Cancelar</button>
        <button class="btn primary">Salvar</button>
    </div>
</form>
