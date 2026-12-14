# Research & Architectural Decisions: Atualização do Produto após Compra

## 1. Mecanismo de integração: Service explícito × Eloquent Observer/Event

- **Decision**: Implementar um Service explícito (`App\Services\AtualizarProdutoAposCompraService`) invocado diretamente por `RegistrarCompraService::executar()` dentro da `DB::transaction()`, imediatamente após `$compra->itens()->create(...)`.
- **Rationale**:
  1. Segue exatamente o padrão já consolidado no projeto (`AtualizarMargemCategoria` na Spec 001 e `RegistrarCompraService` na Spec 005).
  2. Mantém o fluxo explícito, previsível, fácil de explicar em ambiente acadêmico (Constitution VI) e imune a disparos acidentais/duplicados em testes, seeders ou re-saves de `ItemCompra`.
  3. Garante execução garantida dentro da mesma transação com o registro do `Produto` já bloqueado (`lockForUpdate()`) e com `categoria` pré-carregada (`with('categoria')`).
- **Alternatives considered**:
  - Observer em `ItemCompra::created`: rejeitado por esconder efeitos colaterais implícitos, dificultar testes isolados de `ItemCompra` e aumentar risco de consultas N+1 ou atualizações duplicadas.
  - Manter toda a lógica inline em `RegistrarCompraService`: rejeitado por misturar responsabilidades da Spec 005 e Spec 006 e impedir testes unitários focados da regra financeira da Spec 006.

## 2. Reutilização da regra de margem de lucro (sem duplicação e sem `FLOAT`)

- **Decision**: Delegar integralmente o cálculo de `valor_venda` para `Produto::calcularValorVendaPorMargem(string $valorCompra, string $margemLucro): string`, que por sua vez chama `AtualizarMargemCategoria::calcularPreco()`.
- **Rationale**: Existe uma única definição oficial da fórmula de margem no projeto (`valor_compra × (1 + margem_lucro / 100)`, arredondamento meio centavo para cima em centavos inteiros). Reutilizá-la elimina divergências de arredondamento entre a Spec 001 (alteração de margem), a Spec 002 (cadastro de produto) e a Spec 006 (atualização pós-compra).
- **Alternatives considered**: Reimplementar aritmética decimal própria no novo Service — rejeitada por violar a regra de não duplicar regras de negócio.

## 3. Regra de acionamento do recálculo de `valor_venda` (Clarificação Q1:A)

- **Decision**: Recalcular sempre `valor_venda` pela margem vigente da categoria em toda compra válida registrada, independentemente de o `valor_unitario` ser igual ao `valor_compra` anterior ou de `valor_venda` ter sido editado manualmente na Spec 002.
- **Rationale**: Confirmado pelo usuário em 2026-12-05. Elimina condições especiais arbitrárias e assegura coerência total entre `valor_compra`, `margem_lucro` e `valor_venda` após cada compra.
- **Alternatives considered**: Recalcular apenas quando `valor_unitario !== valor_compra` ou apenas quando o custo sobe — rejeitadas conforme decisão da clarificação.

## 4. Precedência em compras com data retroativa (Clarificação Q2:A)

- **Decision**: Atualizar sempre usando o `valor_unitario` da compra recém-registrada (ordem de registro), sem comparar `compra.data` contra compras anteriores.
- **Rationale**: Confirmado pelo usuário em 2026-12-05. Mantém 100% de compatibilidade com a Spec 005 e evita consultas históricas adicionais.
- **Alternatives considered**: Consultar a compra cronologicamente mais recente em `item_compra` × `compra` — rejeitada conforme decisão da clarificação.

## 5. Separação entre atualização financeira (Spec 006) e estoque (Spec 008)

- **Decision**: `AtualizarProdutoAposCompraService` atualiza exclusivamente `valor_compra` e `valor_venda`; `RegistrarCompraService` mantém a atualização de `quantidade_estoque` na mesma transação.
- **Rationale**: Mantém a fronteira limpa entre a Spec 006 (financeiro do produto) e a Spec 008 (entrada no estoque) sem alterar o comportamento consolidado da Spec 005 nem exigir migrações adicionais.
- **Alternatives considered**: Mover o incremento de estoque para dentro de `AtualizarProdutoAposCompraService` — rejeitada por extrapolar o escopo da Spec 006 e invadir a responsabilidade da Spec 008.
