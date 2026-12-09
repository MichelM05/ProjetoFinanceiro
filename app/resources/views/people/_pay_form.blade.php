@php
    $modal = $modal ?? false;
    $net = $toReceive - $toPay;
    $default = $toReceive && $toPay ? 'net' : ($toPay > $toReceive ? 'payable' : 'receivable');
    $fill = fn (int $cents) => \App\Support\Money::format($cents, false);
@endphp
<div class="modal-head"><h2>Acertar com {{ $person->name }}</h2>@if ($modal)<button type="button" class="btn sm" data-close aria-label="Fechar">✕</button>@endif</div>
<form method="POST" action="{{ route('people.settle', $person) }}" data-init="initPayForm">
    @csrf
    <div class="form-errors"></div>

    @if ($toReceive || $toPay)
    <p class="small muted" style="margin:0 0 8px">Escolha uma opção (o valor é preenchido sozinho):</p>
    <div class="quick-pay">
        @if ($toReceive && $toPay)
            <label class="qp"><input type="radio" name="direction" value="net" data-amount="{{ $fill(abs($net)) }}" @checked($default === 'net')>
                <span><b>Acertar a diferença</b><br>
                    <span class="muted small">{{ $net >= 0 ? "{$person->name} te paga" : "Você paga a {$person->name}" }} {{ brl(abs($net)) }} e tudo fica quitado</span></span></label>
        @endif
        @if ($toReceive)
            <label class="qp"><input type="radio" name="direction" value="receivable" data-amount="{{ $fill($toReceive) }}" @checked($default === 'receivable')>
                <span><b>Recebi de {{ $person->name }}</b><br><span class="muted small">tudo em aberto: {{ brl($toReceive) }} (ou digite um valor menor)</span></span></label>
        @endif
        @if ($toPay)
            <label class="qp"><input type="radio" name="direction" value="payable" data-amount="{{ $fill($toPay) }}" @checked($default === 'payable')>
                <span><b>Paguei a {{ $person->name }}</b><br><span class="muted small">tudo em aberto: {{ brl($toPay) }} (ou digite um valor menor)</span></span></label>
        @endif
    </div>
    @else
        <p class="muted">Nada em aberto com {{ $person->name }} até este mês.</p>
        <input type="hidden" name="direction" value="receivable">
    @endif

    <div class="fields" style="margin-top:12px">
        <div class="field"><label for="pay-amount">Valor (R$)</label><input id="pay-amount" name="amount" inputmode="numeric" data-money required placeholder="0,00"></div>
        <div class="field"><label for="pay-date">Data</label><input id="pay-date" name="paid_on" type="date" value="{{ now()->format('Y-m-d') }}" required></div>
    </div>
    <div class="field"><label for="pay-notes">Observação</label><input id="pay-notes" name="notes" maxlength="500" placeholder="Ex.: Pix"></div>
    <p class="small muted" style="margin:0 0 4px">Valores parciais abatem primeiro as compras mais antigas.</p>
    <div class="modal-actions">@if ($modal)<button type="button" class="btn" data-close>Cancelar</button>@endif<button class="btn primary" type="submit">Registrar</button></div>
</form>
