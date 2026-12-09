# Financeiro — guia para agentes

Controle de fatura de cartão e dívidas entre o usuário e contatos. Laravel 13 + Postgres 16 em Docker. Leia o `README.md`.

## Comandos
- Subir: `docker compose up -d` · migrar: `docker compose exec app php artisan migrate`
- Testes: `docker compose exec app php artisan test` (banco `financeiro_test`, criado por `docker/initdb`)
- Estilo: `docker compose exec app vendor/bin/pint`

## Convenções
- O PHP do host não tem driver de banco: rode `php`/`artisan`/`composer` dentro do container `app`.
- Dinheiro sempre em **centavos (int)**; use `App\Support\Money` / `brl()` para converter e exibir.
- Regras de negócio em `app/app/Services/*`; controllers só validam e chamam serviços.
- Sistema de um usuário só: pessoas (`people`) são contatos sem login; `Person::me()` é o "Eu".
- `debts.direction`: `receivable` = a pessoa me deve; `payable` = eu devo. Status vem da soma de `settlements`.
- Adicionar/editar é sempre em **modal**, nunca em tela nova: link com `data-modal` carrega o formulário via fetch (controller devolve a partial quando há o cabeçalho `X-Modal`, ex.: `purchases/_form`); botão com `data-modal="#id"` abre um `<template>` da página. Formulários no modal são enviados por fetch (erros 422 aparecem em `.form-errors`; sucesso recarrega a página). JS em `layouts/app.blade.php`.
- Cores com significado fixo (validadas para daltonismo, claro/escuro): `--s-mine` azul = minha parte, `--s-owe` laranja = eu devo, `--s-others` verde-água = parte dos outros/te devem. Use as mesmas em gráficos e na tabela; valor sempre escrito ao lado da cor.
- Textos da interface e comentários em português. Sem build de front-end: CSS no layout, JS inline nas views.
- Não versionar `app/.env` nem `app/storage/app/import/` (planilhas pessoais).

## Orçamento e investimentos
- Renda em `incomes` (recorrente com `start_month`/`end_month`; mudar valor "a partir de" um mês fecha o registro antigo e cria outro — `IncomeService`).
- `purchases.kind`: `essential` | `lifestyle` | null. `BudgetService` faz a regra 50/30/20 com o "meu custo" de cada lançamento (parcela − o que os outros me devem nela) e as parcelas já compradas para o mês seguinte (referência 30%).
- Gasto fixo: `purchases.is_fixed`/`fixed_until`; o middleware `SyncFixedExpenses` cria os lançamentos até 6 meses à frente.
- Investimentos: `investments` + `investment_movements` (deposit/withdraw); `current_balance` é o saldo informado para calcular rendimento.
- Cores do orçamento (validadas): `--b-ess` violeta = essenciais, `--b-life` magenta = estilo de vida, `--b-inv` amarelo = investido; "sem tipo" = listrado cinza.
- Cards de resumo seguem um padrão único (CSS no layout): `.card.pcard` com `.pcard-head` (título + ações), `.tiles` de `.tile` (rótulo, valor grande, dica com %), barra `.pbar` com segmentos `.seg-*` e `.legend-row` com os valores. Componentes: `x-salary-card` (renda/gastos/investido/vai sobrar) e `x-invoice-breakdown` (composição da fatura), usados no Painel e na Fatura.
