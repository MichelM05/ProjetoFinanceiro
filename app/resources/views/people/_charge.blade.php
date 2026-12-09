@php
    $toReceive = (int) $receivable->sum(fn ($d) => $d->remaining());
    $toPay = (int) $payable->sum(fn ($d) => $d->remaining());
    $net = $toReceive - $toPay;
    $lines = $receivable->map(fn ($d) => '• '.$d->description.' — '.brl($d->remaining()))->implode("\n");
    $msg = "Oi, {$person->name}! Segue o que ficou em aberto:\n\n{$lines}\n\nTotal: ".brl($toReceive);
    if ($toPay) {
        $msg .= "\nDescontando o que eu te devo (".brl($toPay).'), '.($net >= 0 ? 'fica '.brl($net).'.' : 'na verdade eu te devo '.brl(-$net).'.');
    }
@endphp
<div class="modal-head"><h2>Cobrar {{ $person->name }}</h2><button type="button" class="btn sm" data-close aria-label="Fechar">✕</button></div>
@if ($receivable->isEmpty())
    <p class="muted">{{ $person->name }} não te deve nada até este mês. 🎉</p>
    <div class="modal-actions"><button type="button" class="btn" data-close>Fechar</button></div>
@else
<div data-init="initCharge" data-pix-url="{{ route('me.pix') }}">
    <div class="field"><label for="my-pix">Sua chave Pix <span class="muted small">(vai no fim da mensagem; fica salva)</span></label>
        <input id="my-pix" value="{{ $me->pix_key }}" placeholder="CPF, celular, e-mail ou chave aleatória" maxlength="255"></div>
    <div class="field"><label for="charge-text">Mensagem</label>
        <textarea id="charge-text" rows="10" data-base="{{ $msg }}" style="font-size:.9rem"></textarea></div>
    <p class="small muted" style="margin:0" data-feedback></p>
    <div class="modal-actions">
        <button type="button" class="btn" data-copy>Copiar</button>
        <a class="btn primary" data-whatsapp target="_blank" rel="noopener" href="#">Abrir no WhatsApp</a>
    </div>
</div>
@endif
