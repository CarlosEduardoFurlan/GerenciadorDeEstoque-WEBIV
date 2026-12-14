# Quickstart: Validação da Spec 006 — Atualização do Produto após Compra

## Pré-requisitos

- PHP 8.3+ com extensão `pdo_sqlite` habilitada;
- dependências instaladas (`composer install`);
- `.env` configurado com `APP_KEY` e `DB_CONNECTION=sqlite`;
- migrations executadas (`php artisan migrate`).

## Execução dos testes automatizados

```powershell
php artisan test --filter=AtualizarProdutoAposCompraServiceTest
php artisan test --filter=AtualizacaoProdutoAposCompraTest
php artisan test --filter=CompraTest
php artisan test
```

Todos os testes da Spec 006 e toda a suíte existente devem passar sem falhas nem regressões.

## Cenário 1 — Atualização de `valor_compra` e recálculo de `valor_venda` sem média aritmética

1. Autenticar-se e garantir uma categoria `Bebidas` com margem `20,00%`.
2. Cadastrar um produto `Café` nessa categoria com `valor_compra` `10,00`, `valor_venda` `12,00` e `quantidade_estoque` `5`.
3. Registrar uma compra em `/compras/nova` contendo `Café` com `quantidade` `10` e `valor_unitario` `15,00`.
4. Consultar `/produtos`.

**Esperado**: `Café` exibe `valor_compra` **R\$ 15,00** (não a média `12,50`), `valor_venda` **R\$ 18,00** (`15,00 × 1,20`) e `quantidade_estoque` **15**.

## Cenário 2 — Recálculo obrigatório mesmo com preço manual anterior ou custo inalterado (Q1:A)

1. Editar manualmente o `valor_venda` do produto `Café` (custo `15,00`, margem `20,00%`) para `25,00` em `/produtos`.
2. Registrar nova compra do `Café` com o mesmo `valor_unitario` `15,00`.

**Esperado**: `valor_compra` permanece `15,00` e `valor_venda` é recalculado para `18,00` conforme a margem da categoria.

## Cenário 3 — Compras sucessivas (redução de custo e data retroativa — Q2:A)

1. Registrar nova compra do `Café` com data retroativa (ex.: `2026-11-10`) e `valor_unitario` `12,00`.

**Esperado**: prevalece a ordem de registro — `valor_compra` passa a `12,00` e `valor_venda` passa a `14,40`.

## Cenário 4 — Precisão decimal em centavos e margem zero

1. Cadastrar categoria com margem `0,00%` e produto vinculado; registrar compra a `25,50` → conferir `valor_venda` `25,50`.
2. Cadastrar categoria com margem `30,00%` e produto vinculado; registrar compra a `0,05` → conferir `valor_venda` `0,07` (arredondamento meio centavo para cima, idêntico à Spec 001).

## Cenário 5 — Compra inválida e integridade transacional

1. Tentar registrar compra com `valor_unitario` `0` ou negativo: confirmar que `valor_compra` e `valor_venda` permanecem inalterados.
2. Confirmar pelos testes automatizados de rollback (`AtualizacaoProdutoAposCompraTest`) que uma falha no banco durante a atualização de um produto reverte compra, itens, produtos e contas a pagar.

## Cenário 6 — Compatibilidade com a Spec 001

1. Após registrar uma compra que alterou `valor_compra` do `Café` para `12,00`, alterar a margem da categoria `Bebidas` de `20,00%` para `30,00%` em `/categorias`.

**Esperado**: `valor_venda` do `Café` é recalculado sobre o novo custo (`12,00 × 1,30 = 15,60`).
