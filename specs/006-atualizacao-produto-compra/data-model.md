# Data Model: Atualização do Produto após Compra

Esta feature **não cria novas tabelas, colunas nem migrations**. Ela opera exclusivamente sobre entidades e colunas já criadas pelas Specs `001-categorias`, `002-produtos` e `005-compras`.

## Entidades e atributos envolvidos

### `produto` (Spec 002 — alvo da atualização)

| Campo | Tipo no banco | Papel na Spec 006 |
|---|---|---|
| `id` | `bigint` (PK) | Identificador do produto atualizado |
| `categoria_id` | `bigint` (FK → `categoria.id`, `restrictOnDelete`) | Relacionamento obrigatório para obter `margem_lucro` |
| `valor_compra` | `decimal(12, 2)` | **Atualizado** com `item_compra.valor_unitario` (sem média aritmética) |
| `valor_venda` | `decimal(12, 2)` | **Recalculado** sempre via `valor_compra × (1 + margem_lucro / 100)` com arredondamento meio centavo para cima |
| `quantidade_estoque` | `unsignedInteger` | Preservado pela coordenação da compra (Spec 005/008); não alterado pelo Service financeiro |

### `categoria` (Spec 001 — leitura somente)

| Campo | Tipo no banco | Papel na Spec 006 |
|---|---|---|
| `id` | `bigint` (PK) | Chave referenciada por `produto.categoria_id` |
| `margem_lucro` | `decimal(7, 2)` | Percentual não negativo (`>= 0`, até `999.99%`) usado no cálculo de `valor_venda` |

### `compra` e `item_compra` (Spec 005 — origem da atualização)

| Tabela / Campo | Tipo no banco | Papel na Spec 006 |
|---|---|---|
| `compra.id` | `bigint` (PK) | Contexto transacional da compra persistida |
| `item_compra.id` | `bigint` (PK) | Comprova que o item foi efetivamente persistido antes da atualização |
| `item_compra.produto_id` | `bigint` (FK → `produto.id`) | Identifica de forma única o produto na compra (`unique(compra_id, produto_id)`) |
| `item_compra.valor_unitario` | `decimal(12, 2)` | Valor unitário positivo (até 2 casas decimais) que substitui `produto.valor_compra` |

## Invariantes financeiros

1. `valor_compra` após a compra é exatamente igual ao `valor_unitario` normalizado com 2 casas decimais do `ItemCompra` recém-persistido (nunca média aritmética).
2. `valor_venda` após a compra é exatamente igual a `Produto::calcularValorVendaPorMargem(valor_compra, categoria.margem_lucro)`.
3. A fórmula executa aritmética inteira em centavos:
   `preco_centavos = intdiv(custo_centavos * (10000 + margem_em_centesimos) + 5000, 10000)`.
4. Valores unitários `<= 0`, não numéricos ou com mais de 2 casas decimais são rejeitados antes de qualquer persistência.
5. Se qualquer atualização falhar dentro da transação de `RegistrarCompraService`, `compra`, `item_compra`, `produto` e `conta_pagar` retornam integralmente ao estado anterior.

## Transições de estado

- **Antes da compra**: `produto` possui `(valor_compra_anterior, valor_venda_anterior)` e pertence a uma `categoria` com `margem_lucro`.
- **Durante a transação da compra (sucesso)**:
  1. `ItemCompra` é persistido com `valor_unitario`.
  2. `produto.valor_compra` ← `valor_unitario`.
  3. `produto.valor_venda` ← `calcularValorVendaPorMargem(valor_unitario, categoria.margem_lucro)`.
  4. `produto.quantidade_estoque` ← `quantidade_estoque + item.quantidade` (coordenado pela Spec 005).
- **Durante a transação da compra (falha/validação inválida)**:
  - Rollback completo; `produto` mantém `(valor_compra_anterior, valor_venda_anterior, quantidade_estoque_anterior)`.
