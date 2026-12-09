<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <title>@yield('title', 'Financeiro')</title>
    <style>
        :root {
            --bg: #f5f6f8; --surface: #ffffff; --surface-2: #f0f2f5; --border: #e2e5ea;
            --text: #16191f; --muted: #5d6573; --primary: #0f766e; --primary-text: #ffffff;
            --pos: #15803d; --pos-bg: #e7f6ec; --neg: #b42318; --neg-bg: #fdecea;
            --warn: #a15c07; --warn-bg: #fdf3e1; --info-bg: #e8f1fb; --info: #1d5fa8;
            --radius: 12px; --shadow: 0 1px 2px rgba(16, 24, 40, .06);
            --s-mine: #257de0; --s-owe: #f47230; --s-others: #00b894; --track: #eceef1;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f1115; --surface: #181b21; --surface-2: #20242c; --border: #2c313a;
                --text: #e8eaee; --muted: #9aa3b2; --primary: #2dd4bf; --primary-text: #062a26;
                --pos: #4ade80; --pos-bg: #12301e; --neg: #f87171; --neg-bg: #3a1716;
                --warn: #fbbf24; --warn-bg: #3a2a0b; --info-bg: #13263d; --info: #7cb8f5;
                --shadow: none;
                --s-mine: #338ced; --s-owe: #e76624; --s-others: #00a888; --track: #262a32;
            }
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; background: var(--bg); color: var(--text);
            font: 15px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            padding-bottom: calc(72px + env(safe-area-inset-bottom));
        }
        a { color: var(--primary); text-decoration: none; }
        h1 { font-size: 1.35rem; margin: 0 0 4px; }
        h2 { font-size: 1.05rem; margin: 24px 0 10px; }
        .muted { color: var(--muted); }
        .small { font-size: .85rem; }
        .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pos { color: var(--pos); } .neg { color: var(--neg); }

        .topbar {
            position: sticky; top: 0; z-index: 10; background: var(--surface); border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 16px; padding: 10px 16px;
        }
        .brand { font-weight: 700; color: var(--text); margin-right: auto; }
        .nav { display: flex; gap: 4px; }
        .nav a { color: var(--muted); padding: 8px 12px; border-radius: 8px; font-weight: 500; }
        .nav a.active { color: var(--primary); background: var(--surface-2); }
        .nav .icon { display: none; }
        @media (max-width: 720px) {
            .topbar .nav {
                position: fixed; bottom: 0; left: 0; right: 0; background: var(--surface);
                border-top: 1px solid var(--border); justify-content: space-around;
                padding: 6px 4px calc(6px + env(safe-area-inset-bottom));
            }
            .nav a { display: flex; flex-direction: column; align-items: center; font-size: .72rem; padding: 4px 8px; gap: 2px; }
            .nav .icon { display: block; width: 22px; height: 22px; }
        }

        main { max-width: 880px; margin: 0 auto; padding: 16px; }
        main.wide { max-width: 1440px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); padding: 16px; }
        .grid { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
        .stat .label { color: var(--muted); font-size: .82rem; }
        .stat .value { font-size: 1.35rem; font-weight: 650; margin-top: 2px; }
        .stat .hint { color: var(--muted); font-size: .78rem; margin-top: 2px; }

        .list { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-top: 1px solid var(--border); color: var(--text); }
        .row:first-child { border-top: 0; }
        a.row:hover { background: var(--surface-2); }
        .row .grow { flex: 1; min-width: 0; }
        .row .title { font-weight: 550; overflow: hidden; text-overflow: ellipsis; }
        .row .meta { color: var(--muted); font-size: .82rem; display: flex; flex-wrap: wrap; gap: 4px 8px; align-items: center; margin-top: 3px; }
        .row .end { text-align: right; }
        .empty { padding: 24px 16px; text-align: center; color: var(--muted); }

        .chip { display: inline-flex; align-items: center; gap: 4px; border-radius: 999px; padding: 1px 8px; font-size: .75rem; font-weight: 550; background: var(--surface-2); color: var(--muted); white-space: nowrap; }
        .chip.pendente { background: var(--warn-bg); color: var(--warn); }
        .chip.parcial { background: var(--info-bg); color: var(--info); }
        .chip.pago { background: var(--pos-bg); color: var(--pos); }
        .chip.devo { background: var(--neg-bg); color: var(--neg); }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 1px solid var(--border); background: var(--surface); color: var(--text); padding: 9px 14px; border-radius: 10px; font: inherit; font-weight: 550; cursor: pointer; }
        .btn.primary { background: var(--primary); border-color: var(--primary); color: var(--primary-text); }
        .btn.danger { color: var(--neg); }
        .btn.sm { padding: 4px 10px; font-size: .82rem; border-radius: 8px; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .fab { position: fixed; right: 16px; bottom: calc(84px + env(safe-area-inset-bottom)); border-radius: 999px; padding: 14px 20px; box-shadow: 0 4px 14px rgba(0,0,0,.2); z-index: 9; }
        @media (min-width: 721px) { .fab { bottom: 24px; } }

        label { display: block; font-weight: 550; font-size: .88rem; margin-bottom: 4px; }
        input, select, textarea { width: 100%; font: inherit; color: var(--text); background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 9px 11px; }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--primary); outline-offset: -1px; }
        input[type=checkbox], input[type=radio] { width: auto; accent-color: var(--primary); }
        .field { margin-bottom: 14px; }
        .fields { display: grid; gap: 0 12px; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
        .inline { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .extra-pay { border: 1px dashed var(--border); border-radius: 10px; padding: 10px 12px 2px; margin: 0 0 14px; }
        .extra-pay legend { font-weight: 600; font-size: .9rem; padding: 0 4px; }
        /* Cards de resumo (padrão do Painel e da Fatura): título + ações, tiles, barra 100% e legenda com valores */
        .pcard h2 { margin: 0; font-size: 1.05rem; }
        .pcard-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .pcard-head h2 { flex: 1; }
        @media (max-width: 640px) { .pcard-head h2 { flex-basis: 100%; } }
        .tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
        .pgrid.two .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .tiles.three, .pgrid.two .tiles.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        @media (max-width: 640px) { .tiles, .pgrid.two .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } .tiles.three, .pgrid.two .tiles.three { grid-template-columns: 1fr; } }
        .tile { display: flex; flex-direction: column; gap: 2px; background: var(--surface-2); border-radius: 10px; padding: 10px 12px; min-width: 0; }
        .tile .label { color: var(--muted); font-size: .8rem; display: flex; align-items: center; gap: 6px; }
        .tile .value { font-size: 1.3rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tile .hint { color: var(--muted); font-size: .78rem; }
        .tile .ok { color: var(--pos); font-weight: 600; } .tile .warn { color: var(--warn); font-weight: 600; }
        .pbar { display: flex; gap: 2px; height: 22px; border-radius: 6px; overflow: hidden; background: var(--track); }
        .pbar span { display: block; min-width: 3px; }
        .pbar.thin { height: 10px; border-radius: 999px; }
        .pbar.thin span { border-radius: 999px; }
        .mini-bar { position: relative; height: 8px; border-radius: 999px; background: var(--track); margin: 6px 0 2px; }
        .mini-bar span { display: block; height: 100%; border-radius: 999px; }
        .mini-bar i { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--text); border-radius: 1px; }
        .legend-row { display: flex; flex-wrap: wrap; gap: 4px 16px; font-size: .82rem; color: var(--muted); margin-top: 8px; }
        .legend-row b { color: var(--text); font-weight: 650; }
        .pnote { color: var(--muted); font-size: .8rem; margin: 8px 0 0; }
        .pnote.box { background: var(--surface-2); border-radius: 8px; padding: 8px 10px; color: var(--text); }
        .pgrid { display: grid; gap: 16px; }
        .pgrid.two { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: start; }
        @media (max-width: 960px) { .pgrid.two { grid-template-columns: 1fr; } }
        /* Cores: fatura (azul/laranja/verde-água) e orçamento (violeta/magenta/amarelo), validadas para daltonismo */
        :root { --b-ess: #6a4ce2; --b-life: #ee7fac; --b-inv: #f2a600; }
        @media (prefers-color-scheme: dark) { :root { --b-ess: #9887ef; --b-life: #e24d8b; --b-inv: #d28e05; } }
        .seg-mine { background: var(--s-mine); } .seg-owe { background: var(--s-owe); } .seg-others { background: var(--s-others); }
        .seg-ess { background: var(--b-ess); } .seg-life { background: var(--b-life); } .seg-inv { background: var(--b-inv); }
        .seg-none { background: repeating-linear-gradient(45deg, var(--muted) 0 3px, transparent 3px 6px); }
        .seg-left { background: var(--track); outline: 1px solid var(--border); }
        .check-line { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-weight: 500; cursor: pointer; }
        .check-line input[type=checkbox] { width: 18px; height: 18px; margin: 0; }
        .segmented { display: flex; background: var(--surface-2); border-radius: 10px; padding: 3px; gap: 3px; }
        .segmented label { flex: 1; margin: 0; text-align: center; padding: 8px 6px; border-radius: 8px; cursor: pointer; font-weight: 550; color: var(--muted); }
        .segmented input { position: absolute; opacity: 0; pointer-events: none; }
        .segmented label:has(input:checked) { background: var(--surface); color: var(--text); box-shadow: var(--shadow); }

        .flash { padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; background: var(--pos-bg); color: var(--pos); font-weight: 550; }
        .flash.error { background: var(--neg-bg); color: var(--neg); }
        .flash ul { margin: 0; padding-left: 18px; }
        .page-head { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
        .page-head .grow { flex: 1; }
        .month-nav { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 14px; }
        .month-nav a { padding: 6px 12px; }
        details summary { cursor: pointer; font-weight: 600; padding: 4px 0; }

        /* Modal */
        dialog.modal { border: 0; padding: 0; border-radius: 16px; background: var(--surface); color: var(--text); width: min(620px, calc(100vw - 24px)); max-height: calc(100dvh - 24px); box-shadow: 0 20px 60px rgba(0,0,0,.35); }
        dialog.modal::backdrop { background: rgba(10, 12, 16, .55); }
        dialog.modal .modal-body { padding: 18px 20px 20px; overflow: auto; max-height: calc(100dvh - 24px); }
        .modal-head { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
        .modal-head h2 { margin: 0; flex: 1; font-size: 1.15rem; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; position: sticky; bottom: -20px; background: var(--surface); padding: 12px 0 4px; }
        .modal-loading { padding: 40px; text-align: center; color: var(--muted); }
        .form-errors:empty { display: none; }

        /* Tooltip dos gráficos */
        .tip { position: fixed; z-index: 100; pointer-events: none; background: var(--text); color: var(--bg); font-size: .8rem; line-height: 1.4; padding: 8px 10px; border-radius: 8px; max-width: 260px; box-shadow: 0 6px 20px rgba(0,0,0,.25); }
        .tip[hidden] { display: none; }
        .sw { display: inline-block; width: 10px; height: 10px; border-radius: 3px; vertical-align: -1px; margin-right: 6px; }
        .quick-pay { display: grid; gap: 6px; }
        .quick-pay .qp { display: flex; gap: 10px; align-items: flex-start; border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; margin: 0; font-weight: 400; cursor: pointer; }
        .quick-pay .qp:has(input:checked) { border-color: var(--primary); background: color-mix(in srgb, var(--primary) 8%, transparent); }
        .quick-pay input { margin-top: 3px; }

        /* Seletor de pessoas (dropdown com busca, cadastro e edição) */
        .picker-selected:empty { display: none; }
        .picker-selected { margin-bottom: 8px; }
        .picker-selected .row { padding: 6px 8px 6px 12px; }
        .combo { position: relative; }
        .combo-list { position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 20; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.18); max-height: 240px; overflow: auto; padding: 4px; }
        .combo-list .opt { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 8px; cursor: pointer; }
        .combo-list .opt.active, .combo-list .opt:hover { background: var(--surface-2); }
        .combo-list .opt.create { color: var(--primary); font-weight: 600; }
        .combo-list .opt .grow { flex: 1; }
        .combo-list .opt input { padding: 5px 8px; }
        .combo-list .opt-error { color: var(--neg); font-size: .82rem; padding: 4px 10px; }
        .combo-list .opt-edit-btn { opacity: .55; }
        .combo-list .opt:hover .opt-edit-btn { opacity: 1; }
        input.invalid, select.invalid, textarea.invalid { border-color: var(--neg); }
        @media (max-width: 720px) {
            dialog.modal { width: 100vw; max-width: 100vw; margin: auto 0 0; border-radius: 16px 16px 0 0; }
            dialog.modal .modal-body { padding-bottom: calc(20px + env(safe-area-inset-bottom)); }
        }
    </style>
    @stack('head')
</head>
<body>
@auth
<header class="topbar">
    <a class="brand" href="{{ route('home') }}">💸 Financeiro</a>
    <nav class="nav">
        @php $nav = [
            ['home', 'Fatura', 'M3 5h18v14H3zM3 10h18M9 10v9M15 10v9'],
            ['dashboard', 'Painel', 'M3 12l9-8 9 8M5 10v10h14V10'],
            ['investments.index', 'Investir', 'M3 17l6-6 4 4 8-8M15 7h6v6'],
            ['people.index', 'Pessoas', 'M16 19v-1a4 4 0 00-8 0v1M12 11a3 3 0 100-6 3 3 0 000 6M20 19v-1a3 3 0 00-2-2.8M17 5.2a3 3 0 010 5.6'],
        ]; @endphp
        @foreach ($nav as [$name, $label, $path])
            @php $active = $name === 'home' ? request()->routeIs('home', 'invoices.*', 'purchases.*') : request()->routeIs(explode('.', $name)[0].'*'); @endphp
            <a href="{{ route($name) }}" @class(['active' => $active])>
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sm" title="Sair">Sair</button></form>
</header>
@endauth
<main @hasSection('wide') class="wide" @endif>
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<dialog class="modal" id="modal" aria-modal="true"><div class="modal-body"></div></dialog>
@stack('scripts')
<script>
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(() => {});

    /*
     * Modais: qualquer elemento com data-modal abre um modal.
     *  - data-modal="#id-do-template" usa um <template> da própria página;
     *  - data-modal (vazio) num link carrega o href via fetch (o servidor devolve só o formulário).
     * Formulários dentro do modal são enviados por fetch: erro de validação aparece no próprio modal,
     * sucesso recarrega a página (a mensagem de confirmação aparece no topo).
     */
    (() => {
        const modal = document.getElementById('modal');
        const body = modal.querySelector('.modal-body');
        const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

        async function openUrl(url) {
            body.innerHTML = '<div class="modal-loading">Carregando…</div>';
            if (!modal.open) modal.showModal();
            try {
                const res = await fetch(url, { headers: { 'X-Modal': '1' } });
                if (!res.ok) throw new Error(res.status);
                body.innerHTML = await res.text();
                setup();
            } catch (e) {
                body.innerHTML = `<div class="modal-loading">Não consegui abrir (${esc(e.message)}). <button class="btn sm" data-close>Fechar</button></div>`;
            }
        }

        function openTemplate(selector) {
            const tpl = document.querySelector(selector);
            if (!tpl) return;
            body.replaceChildren(tpl.content.cloneNode(true));
            modal.showModal();
            setup();
        }

        function setup() {
            body.querySelectorAll('form').forEach((f) => f.addEventListener('submit', submit));
            body.querySelectorAll('[data-init]').forEach((el) => window[el.dataset.init]?.(el));
            body.querySelector('[autofocus]')?.focus();
        }

        function showErrors(form, messages, fields = {}) {
            const box = form.querySelector('.form-errors') || body.querySelector('.form-errors');
            if (box) box.innerHTML = `<div class="flash error"><ul>${messages.map((m) => `<li>${esc(m)}</li>`).join('')}</ul></div>`;
            for (const key of Object.keys(fields)) {
                const name = key.replace(/\.(\w+)/g, '[$1]');
                form.querySelectorAll(`[name="${name}"], [name="${name}[]"]`).forEach((el) => el.classList.add('invalid'));
            }
            (box || form).scrollIntoView({ block: 'nearest' });
        }

        async function submit(e) {
            e.preventDefault();
            const form = e.currentTarget;
            if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;
            const button = form.querySelector('[type=submit]');
            if (button) button.disabled = true;
            form.querySelectorAll('.invalid').forEach((el) => el.classList.remove('invalid'));
            try {
                const res = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), redirect: 'manual',
                    headers: { Accept: 'application/json', 'X-Modal': '1' },
                });
                if (res.type === 'opaqueredirect' || res.ok) { location.reload(); return; }
                if (res.status === 422) {
                    const data = await res.json();
                    showErrors(form, Object.values(data.errors || {}).flat().concat(data.errors ? [] : [data.message]), data.errors || {});
                } else if (res.status === 419) {
                    showErrors(form, ['Sua sessão expirou. Recarregue a página e tente de novo.']);
                } else {
                    showErrors(form, [`Algo deu errado (erro ${res.status}).`]);
                }
            } catch (err) {
                showErrors(form, ['Sem conexão com o servidor.']);
            }
            if (button) button.disabled = false;
        }

        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-modal]');
            if (opener) {
                e.preventDefault();
                opener.dataset.modal ? openTemplate(opener.dataset.modal) : openUrl(opener.href);
                return;
            }
            if (e.target.closest('[data-close]') || e.target === modal) modal.close();
        });
        modal.addEventListener('close', () => body.replaceChildren());
    })();

    /* Formulário de compra: mostra/esconde campos e calcula a divisão ao vivo. */
    window.initPurchaseForm = (form) => {
        const parse = (v) => {
            v = (v || '').replace(/[^\d.,-]/g, '');
            if (!v) return null;
            const c = v.lastIndexOf(','), d = v.lastIndexOf('.');
            if (c > d) v = v.replace(/\./g, '').replace(',', '.');
            else if (d > -1 && c > -1) v = v.replace(/,/g, '');
            else if (d > -1 && v.length - d - 1 === 3) v = v.replace(/\./g, '');
            const n = Math.round(parseFloat(v) * 100);
            return Number.isFinite(n) ? n : null;
        };
        const brl = (c) => (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
        const meId = {{ \App\Models\Person::me()->id ?? 0 }};
        const hint = form.querySelector('[data-installments-hint]');

        function update() {
            const type = form.querySelector('[name=type]:checked')?.value;
            form.querySelectorAll('[data-show]').forEach((el) => el.hidden = el.dataset.show !== type);

            const isFixed = form.querySelector('input[type=checkbox][name=is_fixed]')?.checked;
            form.querySelectorAll('[data-not-fixed]').forEach((el) => el.hidden = !!isFixed);
            form.querySelectorAll('[data-fixed]').forEach((el) => el.hidden = !isFixed);
            const monthLabel = form.querySelector('[data-month-label]');
            if (monthLabel) monthLabel.textContent = isFixed ? 'Primeira fatura' : 'Fatura da parcela atual';
            const amountLabel = form.querySelector('[data-amount-label]');
            if (amountLabel) amountLabel.textContent = isFixed ? 'Valor por mês (R$)' : 'Valor da parcela (R$)';

            const total = Number(form.installments_total.value) || 1, first = Number(form.first_installment.value) || 1;
            hint.textContent = isFixed
                ? 'Será lançado automaticamente em todas as faturas, com a mesma divisão' + (form.fixed_until?.value ? ', até a última fatura escolhida.' : ', até você definir a última fatura.')
                : total > 1
                ? `Serão lançadas ${Math.max(total - first + 1, 0)} parcela(s) (${first}/${total} até ${total}/${total}), uma em cada fatura a partir do mês escolhido.` : '';

            const amount = parse(form.amount.value) ?? 0;
        const withMe = form.querySelector('input[type=checkbox][name=include_me]')?.checked;
        const rows = [...form.querySelectorAll('[name="participants[]"]')].map((el) => ({
            id: Number(el.value), custom: parse(form.querySelector(`[name="custom[${el.value}]"]`)?.value),
        })).filter((r) => r.id !== meId);
        if (withMe) rows.push({ id: meId, custom: null });
        const on = [...rows].sort((a, b) => (a.id === meId) - (b.id === meId));
        const fixed = on.filter((r) => r.custom !== null).reduce((s, r) => s + r.custom, 0);
        const free = on.filter((r) => r.custom === null);
        const rest = amount - fixed, base = free.length ? Math.floor(rest / free.length) : 0;
        const extra = free.length ? rest - base * free.length : 0;
        const equal = new Map(free.map((r, i) => [r.id, base + (i < extra ? 1 : 0)]));
        rows.forEach((r) => {
            const el = form.querySelector(`[data-preview="${r.id}"]`);
            if (!el) return;
            el.textContent = brl(r.custom ?? equal.get(r.id));
            el.style.color = rest < 0 ? 'var(--neg)' : '';
        });
        const meHint = form.querySelector('[data-me-hint]'), splitHint = form.querySelector('[data-split-hint]');
        if (meHint) meHint.textContent = withMe && amount ? `(sua parte: ${brl(equal.get(meId) ?? 0)})` : '';
        if (splitHint) {
            const n = rows.length - (withMe ? 1 : 0);
            splitHint.textContent = !n ? '' : withMe
                ? (n === 1 ? 'Cada um paga metade.' : `Dividido entre você e mais ${n} pessoa(s).`)
                : (n === 1 ? 'A pessoa te deve o valor todo.' : 'As pessoas escolhidas dividem o valor todo entre elas.');
        }
    }
        form.addEventListener('input', update);
        form.addEventListener('change', update);

        const people = JSON.parse(form.querySelector('[data-people]')?.textContent || '[]');
        form.querySelectorAll('[data-picker]').forEach((el) => window.initPersonPicker(el, people, update));
        update();
    };

    /*
     * Seletor de pessoas: campo de busca com dropdown.
     *  - data-picker="multi": cada pessoa escolhida vira uma linha (participants[] + custom[id] + prévia do valor);
     *  - data-picker="single": guarda o id escolhido no input hidden [data-single].
     * Digitar um nome que não existe mostra "+ Cadastrar"; o ✎ renomeia a pessoa ali mesmo.
     * `people` é compartilhado entre os seletores do mesmo formulário.
     */
    window.initPersonPicker = (picker, people, onChange) => {
        const multi = picker.dataset.picker === 'multi';
        const input = picker.querySelector('.combo-input');
        const list = picker.querySelector('.combo-list');
        const box = picker.querySelector('.picker-selected');
        const single = picker.querySelector('[data-single]');
        const token = document.querySelector('meta[name=csrf-token]')?.content;
        const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const norm = (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        const label = (p) => p.is_me ? 'Eu' : p.name;
        const byId = (id) => people.find((p) => p.id === Number(id));
        let items = [], active = 0, editingId = null, typed = false, error = '';

        const selectedIds = () => multi ? [...box.querySelectorAll('[name="participants[]"]')].map((i) => Number(i.value)) : [];

        function addRow(p, custom = '') {
            if (selectedIds().includes(p.id)) return;
            const row = document.createElement('div');
            row.className = 'row';
            row.innerHTML = `<span class="grow" data-person-name="${p.id}">${esc(label(p))}</span>
                <input type="hidden" name="participants[]" value="${p.id}">
                <input name="custom[${p.id}]" value="${esc(custom)}" inputmode="numeric" data-money placeholder="igual" style="width:96px" aria-label="Valor de ${esc(label(p))}">
                <span class="num small muted" data-preview="${p.id}" style="width:80px;text-align:right"></span>
                <button type="button" class="btn sm" title="Remover" aria-label="Remover ${esc(label(p))}">✕</button>`;
            row.querySelector('button').addEventListener('click', () => { row.remove(); onChange(); });
            box.append(row);
        }

        function select(p) {
            error = '';
            if (multi) { addRow(p); input.value = ''; typed = false; render(); }
            else { single.value = p.id; input.value = label(p); typed = false; close(); }
            onChange();
        }

        async function request(url, data) {
            const body = new FormData();
            for (const [k, v] of Object.entries(data)) body.append(k, v);
            const res = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(Object.values(json.errors || {}).flat()[0] || json.message || `Erro ${res.status}`);
            return json;
        }

        async function create(name) {
            try {
                const p = await request(picker.dataset.storeUrl, { name });
                people.push(p);
                people.sort((a, b) => (b.is_me - a.is_me) || a.name.localeCompare(b.name, 'pt-BR'));
                select(p);
            } catch (e) { error = e.message; render(); }
        }

        async function rename(p, name) {
            try {
                const saved = await request(picker.dataset.updateUrl.replace('__ID__', p.id), { _method: 'PUT', name });
                p.name = saved.name;
                document.querySelectorAll(`[data-person-name="${p.id}"]`).forEach((el) => el.textContent = saved.name);
                document.querySelectorAll('[data-picker="single"]').forEach((el) => {
                    if (Number(el.querySelector('[data-single]').value) === p.id) el.querySelector('.combo-input').value = saved.name;
                });
                editingId = null; error = '';
                render();
                input.focus();
            } catch (e) { error = e.message; render(); }
        }

        function render() {
            const q = typed ? norm(input.value) : '';
            const taken = selectedIds();
            items = people
                .filter((p) => !taken.includes(p.id) && !(picker.dataset.excludeMe !== undefined && p.is_me))
                .filter((p) => !q || norm(label(p)).includes(q))
                .map((p) => ({ p }));
            if (q && !people.some((p) => norm(label(p)) === q)) items.push({ create: input.value.trim() });
            active = Math.min(active, Math.max(items.length - 1, 0));

            list.innerHTML = '';
            if (error) list.insertAdjacentHTML('beforeend', `<div class="opt-error">${esc(error)}</div>`);
            if (!items.length) list.insertAdjacentHTML('beforeend', '<div class="opt muted">Ninguém para adicionar</div>');
            items.forEach((it, i) => {
                const opt = document.createElement('div');
                opt.className = 'opt' + (i === active ? ' active' : '') + (it.create ? ' create' : '');
                if (it.create) {
                    opt.innerHTML = `+ Cadastrar “${esc(it.create)}”`;
                } else if (editingId === it.p.id) {
                    opt.innerHTML = `<input class="opt-edit" value="${esc(it.p.name)}" aria-label="Novo nome"><button type="button" class="btn sm primary" data-save>Salvar</button><button type="button" class="btn sm" data-cancel>✕</button>`;
                } else {
                    opt.innerHTML = `<span class="grow">${esc(label(it.p))}</span>` + (it.p.is_me ? '' : '<button type="button" class="btn sm opt-edit-btn" title="Editar nome">✎</button>');
                }
                opt.addEventListener('mousedown', (e) => { if (!e.target.closest('input')) e.preventDefault(); });
                opt.addEventListener('click', (e) => {
                    if (e.target.closest('.opt-edit-btn')) { editingId = it.p.id; error = ''; render(); list.querySelector('.opt-edit')?.select(); return; }
                    if (e.target.closest('[data-save]')) { rename(it.p, list.querySelector('.opt-edit').value.trim()); return; }
                    if (e.target.closest('[data-cancel]')) { editingId = null; render(); input.focus(); return; }
                    if (e.target.closest('input')) return;
                    it.create ? create(it.create) : select(it.p);
                });
                opt.querySelector('.opt-edit')?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') { e.preventDefault(); rename(it.p, e.target.value.trim()); }
                    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); editingId = null; render(); input.focus(); }
                });
                list.append(opt);
            });
            list.hidden = false;
            list.querySelector('.active')?.scrollIntoView({ block: 'nearest' });
        }

        function close() {
            list.hidden = true; editingId = null; error = '';
            if (!multi) { const p = byId(single.value); input.value = p ? label(p) : ''; typed = false; }
        }

        input.addEventListener('focus', () => { if (!multi) input.select(); render(); });
        input.addEventListener('input', () => { typed = true; active = 0; error = ''; render(); });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) render(); else { active = Math.min(active + 1, items.length - 1); render(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                const it = items[active];
                if (!list.hidden && it) it.create ? create(it.create) : select(it.p);
            } else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); e.stopPropagation(); close(); }
        });
        picker.addEventListener('focusout', (e) => { if (!picker.contains(e.relatedTarget)) setTimeout(() => { if (!picker.contains(document.activeElement)) close(); }, 120); });

        // Valores iniciais (edição)
        if (multi) {
            JSON.parse(picker.dataset.selected || '[]').forEach((s) => { const p = byId(s.id); if (p) addRow(p, s.custom || ''); });
        } else if (picker.dataset.selected) {
            const p = byId(picker.dataset.selected);
            if (p) { single.value = p.id; input.value = label(p); }
        }
    };

    /* Registrar pagamento: as opções rápidas preenchem o valor. */
    window.initPayForm = (form) => {
        const amount = form.querySelector('[name=amount]');
        const sync = () => {
            const opt = form.querySelector('[name=direction]:checked');
            if (!opt?.dataset.amount) return;
            amount.value = opt.dataset.amount;
            amount.readOnly = opt.value === 'net';
        };
        form.querySelectorAll('[name=direction]').forEach((r) => r.addEventListener('change', sync));
        sync();
    };

    /* Cobrar: monta a mensagem, copia e abre no WhatsApp; salva a chave Pix. */
    window.initCharge = (root) => {
        const pix = root.querySelector('#my-pix'), text = root.querySelector('#charge-text');
        const wa = root.querySelector('[data-whatsapp]'), feedback = root.querySelector('[data-feedback]');
        const token = document.querySelector('meta[name=csrf-token]')?.content;
        const savedPix = pix.value;
        const build = () => {
            text.value = text.dataset.base + (pix.value.trim() ? `\n\nPix: ${pix.value.trim()}` : '');
            wa.href = 'https://wa.me/?text=' + encodeURIComponent(text.value);
        };
        const savePix = () => {
            if (pix.value.trim() === savedPix) return;
            const body = new FormData(); body.append('pix_key', pix.value.trim());
            fetch(root.dataset.pixUrl, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } }).catch(() => {});
        };
        pix.addEventListener('input', build);
        text.addEventListener('input', () => { wa.href = 'https://wa.me/?text=' + encodeURIComponent(text.value); });
        root.querySelector('[data-copy]').addEventListener('click', async () => {
            savePix();
            try { await navigator.clipboard.writeText(text.value); }
            catch { text.select(); document.execCommand('copy'); }
            feedback.textContent = '✓ Mensagem copiada. É só colar na conversa.';
        });
        wa.addEventListener('click', savePix);
        build();
    };

    /* Tooltip: qualquer elemento com data-tip (texto; quebras com \n). */
    (() => {
        const tip = document.createElement('div');
        tip.className = 'tip'; tip.hidden = true; tip.setAttribute('role', 'tooltip');
        document.body.append(tip);
        const show = (el, x, y) => {
            tip.textContent = el.dataset.tip; tip.style.whiteSpace = 'pre-line'; tip.hidden = false;
            const r = tip.getBoundingClientRect();
            tip.style.left = Math.min(Math.max(8, x - r.width / 2), innerWidth - r.width - 8) + 'px';
            tip.style.top = (y - r.height - 12 < 8 ? y + 18 : y - r.height - 12) + 'px';
        };
        document.addEventListener('pointermove', (e) => {
            const el = e.target.closest?.('[data-tip]');
            el ? show(el, e.clientX, e.clientY) : (tip.hidden = true);
        });
        document.addEventListener('focusin', (e) => {
            const el = e.target.closest?.('[data-tip]');
            if (el) { const r = el.getBoundingClientRect(); show(el, r.left + r.width / 2, r.top); }
        });
        document.addEventListener('focusout', () => tip.hidden = true);
        document.addEventListener('scroll', () => tip.hidden = true, true);
    })();

    /* Modal de renda: "todo mês" mostra o campo "Até". */
    window.initIncomeForm = (form) => {
        const box = form.querySelector('input[type=checkbox][name=recurring]');
        const sync = () => {
            form.querySelectorAll('[data-recurring-only]').forEach((el) => el.hidden = !box.checked);
            form.querySelector('[data-start-label]').textContent = box.checked ? 'A partir de' : 'Mês';
        };
        box.addEventListener('change', sync); sync();
    };

    /* Modal de valor recebido/pago: botões "Tudo" e seletor de quem pagou. */
    window.initReceivedForm = (form) => {
        form.addEventListener('click', (e) => {
            const b = e.target.closest('[data-fill]');
            if (!b) return;
            const input = form.querySelector(b.dataset.fill);
            input.value = b.dataset.value; input.focus();
        });
        const people = JSON.parse(form.querySelector('[data-people]')?.textContent || '[]');
        form.querySelectorAll('[data-picker]').forEach((el) => window.initPersonPicker(el, people, () => {}));
    };

    /*
     * Máscara de dinheiro: campos com data-money aceitam só números e mostram 1.234,56
     * (digitar 6250 vira 62,50). Campo apagado fica vazio (ex.: "igual" na divisão).
     */
    window.formatMoney = (raw) => {
        const digits = String(raw).replace(/\D/g, '').replace(/^0+/, '').slice(0, 11);
        if (!digits) return '';
        const cents = digits.padStart(3, '0');
        const int = cents.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return int + ',' + cents.slice(-2);
    };
    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input[data-money]') || el.readOnly) return;
        const before = el.value.length - el.selectionStart; // mantém o cursor a partir do fim
        el.value = window.formatMoney(el.value);
        const pos = Math.max(0, el.value.length - before);
        el.setSelectionRange(pos, pos);
    }, true);

    // Formulários com data-init também funcionam fora do modal (página aberta direto)
    document.querySelectorAll('main [data-init]').forEach((el) => window[el.dataset.init]?.(el));
</script>
</body>
</html>
