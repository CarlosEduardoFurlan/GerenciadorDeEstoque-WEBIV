# Feature Specification: Compras

**Feature Branch**: `feature/005-compras`  
**Status**: Clarificada  
**Dependencies**: Specs 002, 003 e 004

## Clarifications

- A quantidade de linhas de produtos da compra é independente do número de parcelas. A forma de pagamento divide o valor total da compra em parcelas; cada linha representa um produto distinto.
- O valor de compra do produto passa a ser o último `valor_unitario` informado na compra.
- O `dia` do item da forma de pagamento representa dias corridos após a data da compra.
- Deve existir um item de forma de pagamento para cada parcela; a porcentagem de cada item define o valor da conta a pagar.
- Toda conta a pagar criada começa com situação `Pendente` e sem data de pagamento.
- A compra, seus itens, atualização de produtos e contas a pagar devem ser persistidos em uma transação única.

## User Stories

### US1 — Registrar compra (P1)

Como usuário autenticado, quero registrar uma compra com fornecedor, documento, data, forma de pagamento e itens para atualizar o custo e o estoque dos produtos.

**Acceptance scenarios**

1. Dados válidos criam a compra, seus itens e o valor total calculado pela soma de quantidade × valor unitário.
2. Cada produto comprado tem o estoque acrescido e o valor de compra substituído pelo último valor unitário informado.
3. A forma de pagamento cria uma conta a pagar para cada item de parcelamento, com valor proporcional, vencimento por dias corridos e situação `Pendente`.
4. Dados ausentes, valores não positivos, quantidade inválida, fornecedor/produto/forma inexistente, produto repetido ou forma de pagamento inválida rejeitam a operação sem alterações parciais. A quantidade de produtos pode ser diferente da quantidade de parcelas.

### US2 — Consultar compras (P2)

Como usuário autenticado, quero listar compras paginadas e visualizar seus itens, fornecedor, forma de pagamento e contas geradas.

**Acceptance scenarios**

1. A listagem exibe no máximo 10 compras por página e um resumo em português.
2. A página de detalhes exibe os dados da compra, itens, total e contas a pagar vinculadas.
3. Usuários não autenticados são redirecionados para o login em todas as rotas.

## Functional Requirements

- **FR-001**: Permitir registrar compras autenticadas com documento, fornecedor, data, forma de pagamento e ao menos um item.
- **FR-002**: Cada item deve conter produto, quantidade inteira positiva, valor unitário positivo e valor total calculado no backend.
- **FR-003**: O valor total da compra deve ser a soma dos valores totais dos itens, sem aceitar total informado pelo cliente.
- **FR-004**: Ao salvar, atualizar atomicamente `produto.valor_compra` e somar `produto.quantidade_estoque`.
- **FR-005**: Gerar uma conta a pagar por item da forma de pagamento, usando `compra.valor × porcentagem / 100`, vencimento `data + dia`, documento da compra, fornecedor e situação `Pendente`.
- **FR-006**: Validar que a forma de pagamento possui um item válido por parcela e percentuais que somam 100%; a quantidade de linhas de produtos da compra é independente do parcelamento.
- **FR-007**: Listar compras com paginação de 10 registros e exibir estado vazio e resumo em português.
- **FR-008**: Exigir autenticação e validação backend em todas as operações.
- **FR-009**: Permanecer restrita ao registro/consulta de compras e aos efeitos necessários de 006, 007 e 008; baixa de contas a pagar será futura.

## Edge Cases

- Quantidade zero, negativa ou decimal deve ser rejeitada.
- Valores monetários zero, negativos ou com mais de duas casas devem ser rejeitados.
- Produto repetido em dois itens deve ser rejeitado para evitar atualização ambígua.
- Uma compra pode ter um produto e várias parcelas, ou vários produtos e uma parcela; as parcelas são calculadas sobre o total da compra.
- Falha durante a criação de conta ou atualização de produto deve reverter compra, itens, estoque, custo e contas.
- Percentuais monetários devem preservar centavos; a última parcela recebe o ajuste de arredondamento para que a soma seja exatamente o total.

## Success Criteria

- 100% dos registros inválidos não deixam compra, item, estoque, custo ou conta parcial.
- 100% das compras válidas atualizam produtos e geram as contas esperadas.
- Listagens exibem no máximo 10 registros e resumo em português em qualquer quantidade de resultados.
- Rotas de compra redirecionam visitantes não autenticados para login.
