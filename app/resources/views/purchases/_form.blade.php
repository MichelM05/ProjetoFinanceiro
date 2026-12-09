@php
    $editing = (bool) $purchase;
    $locked = $locked ?? false;
    $modal = $modal ?? false;
    $val = fn (string $key, $default = null) => old($key, $values[$key] ?? $default);
    $type = $val('type', 'mine');
    $participants = array_map('intval', (array) $val('participants', []));
    $custom = (array) $val('custom', []);
@endphp
<div class="modal-head">
    <h2>{{ $editing ? 'Editar compra' : 'Nova compra' }}</h2>
    @if ($modal)<button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>@endif
</div>

@if ($locked)
    <div class="flash error">Esta compra já tem pagamentos registrados. Você pode mudar descrição, categoria e observações; para mudar valores ou divisão, desfaça os pagamentos primeiro.</div>
@endif
@if ($editing && $purchase->needs_review && $purchase->review_note)
    <div class="flash error">⚠ {{ $purchase->review_note }}</div>
@endif

<form method="POST" action="{{ $editing ? route('purchases.update', $purchase) : route('purchases.store') }}" data-init="initPurchaseForm">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="form-errors"></div>

    <div class="field"><label for="description">Descrição</label>
        <input id="description" name="description" value="{{ $val('description') }}" required maxlength="255" placeholder="Ex.: Mercado, Uber, Pizza" autofocus></div>

    <div class="fields">
        <div class="field"><label for="amount" data-amount-label>Valor da parcela (R$)</label>
            <input id="amount" name="amount" value="{{ $val('amount') }}" required inputmode="numeric" placeholder="0,00" data-money></div>
        <div class="field"><label for="purchase_date">Data da compra</label>
            <input id="purchase_date" name="purchase_date" type="date" value="{{ $val('purchase_date') }}" required></div>
    </div>
    <label class="check-line" style="margin:0 0 12px">
        <input type="hidden" name="is_fixed" value="0">
        <input type="checkbox" name="is_fixed" value="1" @checked((bool) $val('is_fixed', false))>
        <span>Gasto fixo <span class="muted small">(repete todo mês: assinatura, conta, mensalidade)</span></span>
    </label>
    <div class="fields">
        <div class="field" data-not-fixed><label for="first_installment">Parcela atual</label>
            <input id="first_installment" name="first_installment" type="number" min="1" max="99" value="{{ $val('first_installment', 1) }}" required></div>
        <div class="field" data-not-fixed><label for="installments_total">Total de parcelas</label>
            <input id="installments_total" name="installments_total" type="number" min="1" max="99" value="{{ $val('installments_total', 1) }}" required></div>
        <div class="field"><label for="invoice_month" data-month-label>Fatura da parcela atual</label>
            <input id="invoice_month" name="invoice_month" type="month" value="{{ $val('invoice_month') }}" required></div>
        <div class="field" data-fixed hidden><label for="fixed_until">Última fatura <span class="muted small">(vazio = sem fim)</span></label>
            <input id="fixed_until" name="fixed_until" type="month" value="{{ $val('fixed_until') }}"></div>
    </div>
    <p class="small muted" data-installments-hint style="margin-top:-6px"></p>

    <div class="field">
        <label>De quem é essa compra?</label>
        <div class="segmented" role="radiogroup">
            <label><input type="radio" name="type" value="mine" @checked($type === 'mine')> Só minha</label>
            <label><input type="radio" name="type" value="split" @checked($type === 'split')> Dividir / de outros</label>
            <label><input type="radio" name="type" value="owe" @checked($type === 'owe')> Eu devo a alguém</label>
        </div>
    </div>

    @php
        $peopleJson = $people->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'is_me' => $p->is_me])->values();
        $selectedJson = collect($participants)->map(fn ($id) => ['id' => $id, 'custom' => $custom[$id] ?? ''])->values();
    @endphp
    <script type="application/json" data-people>@json($peopleJson)</script>

    <div class="field" data-show="split">
        <label>Com quem? <span class="muted small">(valor vazio = dividir igualmente)</span></label>
        <div class="picker" data-picker="multi" data-exclude-me data-selected="{{ $selectedJson->toJson() }}"
             data-store-url="{{ route('people.store') }}" data-update-url="{{ route('people.update', '__ID__') }}">
            <div class="list picker-selected"></div>
            <div class="combo">
                <input class="combo-input" placeholder="+ Adicionar pessoa (busque ou digite um nome novo)" autocomplete="off" aria-label="Adicionar pessoa">
                <div class="combo-list" hidden></div>
            </div>
        </div>
        <label class="check-line">
            <input type="hidden" name="include_me" value="0">
            <input type="checkbox" name="include_me" value="1" @checked((bool) $val('include_me', false))>
            <span>Dividir comigo também <span class="muted small" data-me-hint></span></span>
        </label>
        <p class="small muted" data-split-hint style="margin:4px 0 0"></p>
    </div>

    <div class="field" data-show="owe">
        <label>A quem você deve?</label>
        <div class="picker" data-picker="single" data-exclude-me data-selected="{{ $val('owe_person_id') }}"
             data-store-url="{{ route('people.store') }}" data-update-url="{{ route('people.update', '__ID__') }}">
            <input type="hidden" name="owe_person_id" data-single value="">
            <div class="combo">
                <input class="combo-input" placeholder="Escolha ou digite um nome…" autocomplete="off" aria-label="A quem você deve">
                <div class="combo-list" hidden></div>
            </div>
        </div>
    </div>

    @php $kind = $val('kind'); @endphp
    <div class="field">
        <label>Tipo de gasto <span class="muted small">(regra 50/30/20 do painel; conta só a sua parte)</span></label>
        <div class="segmented" role="radiogroup">
            <label title="Moradia, mercado, contas, transporte, saúde, educação"><input type="radio" name="kind" value="essential" @checked($kind === 'essential')> Essencial</label>
            <label title="Lazer, restaurante, delivery, compras, assinaturas, viagens"><input type="radio" name="kind" value="lifestyle" @checked($kind === 'lifestyle')> Estilo de vida</label>
            <label><input type="radio" name="kind" value="" @checked(! $kind)> Não sei</label>
        </div>
    </div>

    <div class="field"><label for="notes">Observação <span class="muted small">(opcional)</span></label>
        <textarea id="notes" name="notes" rows="2" placeholder="Ex.: presente da Isadora, pagar com a Caixinha">{{ $val('notes') }}</textarea></div>

    @if ($editing)
        <div class="field inline"><input type="hidden" name="needs_review" value="0">
            <label class="inline" style="margin:0"><input type="checkbox" name="needs_review" value="1" @checked($val('needs_review'))> Precisa de revisão</label></div>
    @endif

    <div class="modal-actions">
        @if ($modal)<button type="button" class="btn" data-close>Cancelar</button>@endif
        <button class="btn primary" type="submit">{{ $editing ? 'Salvar' : 'Lançar compra' }}</button>
    </div>
</form>

@if ($editing)
    <form method="POST" action="{{ route('purchases.destroy', $purchase) }}" data-confirm="Excluir esta compra e todas as parcelas?" style="margin-top:12px">
        @csrf @method('DELETE')
        <div class="form-errors"></div>
        <button class="btn danger sm" type="submit" @disabled($locked)>Excluir compra</button>
    </form>
@endif
