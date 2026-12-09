# Financeiro

Controle das faturas do cartão e de **quem deve quem**, substituindo a planilha "Fatura Nubank".
Laravel 13 + Postgres 16, tudo em Docker. Site responsivo e instalável no celular (PWA).

## Subir

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed   # cria o usuário a partir de ADMIN_* no app/.env
```

Acesse http://localhost:8010 e entre com `ADMIN_EMAIL` / `ADMIN_PASSWORD` do `app/.env`.
No celular (mesma rede): `http://<ip-do-computador>:8010` → menu do navegador → "Adicionar à tela inicial".

## Como funciona

- **Compra**: lançada uma vez, com valor da parcela, parcela atual/total e a fatura da parcela atual.
  As parcelas seguintes caem automaticamente nas próximas faturas.
- **Divisão**: "Só minha", "Dividir / de outros" (igual ou com valores personalizados; "Eu" pode participar)
  ou "Eu devo a alguém" (o antigo "Pagar X" da planilha).
- **Dívidas**: cada parcela dividida gera uma dívida por pessoa. Pagamentos podem ser parciais;
  o status (pendente/parcial/pago) é calculado.
- **Pagamento solto** na página da pessoa abate das dívidas mais antigas primeiro.
- **Lançamento avulso**: empréstimos e Pix fora do cartão.
- **Pago com**: fonte do dinheiro (Caixinha, 13º...).
- Valores são guardados em centavos.

## Importar a planilha antiga

Exporte a aba da fatura como CSV e rode:

```bash
cp ~/Downloads/Faturas-26.csv app/storage/app/import/
docker compose exec app php artisan fatura:import storage/app/import/Faturas-26.csv --mes=2026-11 --simular
docker compose exec app php artisan fatura:import storage/app/import/Faturas-26.csv --mes=2026-11
```

Regras da coluna Observação: `Pagar X` = eu devo a X; `Pagar com o 13º` e `Caixinha` = fonte de pagamento;
`A + B + Eu` = divisão igual. Apelidos das pessoas ficam em `app/config/financeiro.php`.
O que não dá para interpretar vira "Revisar" (link no painel). Reimportar o mesmo arquivo não duplica.

## Testes

```bash
docker compose exec app php artisan test     # usa o banco financeiro_test
docker compose exec app vendor/bin/pint      # estilo
```
