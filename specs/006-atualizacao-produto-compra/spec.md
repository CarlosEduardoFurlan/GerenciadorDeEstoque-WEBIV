# Feature Specification: Atualização do Produto após Compra

**Feature Branch**: `feature/006-atualizacao-produto-compra`

**Created**: 2026-12-05

**Status**: Clarificada

**Input**: User description: "Sprint 2 do Integrante 2 — Feature 006 — Atualização do Produto após Compra: ao registrar uma compra, atualizar o valor de compra do produto conforme o valor unitário praticado na operação (sem média aritmética) e manter o valor de venda coerente com a margem de lucro da categoria, de forma atômica na transação da compra."

## Clarifications

### Decisões herdadas dos módulos dependentes (Specs 001, 002 e 005)

- **Regra de margem de lucro (Spec 001 — Categorias)**: A margem de lucro pertence à categoria vinculada ao produto e é expressa em percentual não negativo (com até duas casas decimais). A fórmula vigente para composição do preço de venda é `valor_venda = valor_compra × (1 + margem_lucro / 100)`, arredondada ao centavo (meio centavo para cima), sem uso de ponto flutuante para dinheiro. Exemplo: custo R\$ 100,00 com margem 30,00% resulta em R\$ 130,00.
- **Regra de atualização de custo (Spec 005 — Compras e Constitution)**: O `valor_compra` do produto é substituído pelo valor unitário praticado no item da compra registrada. A antiga exigência de média aritmética foi removida dos requisitos vigentes e NÃO deve ser implementada.
- **Unicidade de item por compra (Spec 005 — Compras)**: Uma mesma compra não permite repetir o mesmo produto em dois itens distintos, eliminando ambiguidade de múltiplos valores unitários para o mesmo produto dentro de uma única compra.
- **Imutabilidade de compras no escopo atual (Spec 005 — Compras)**: O módulo de compras contempla atualmente apenas cadastro e consulta (não há edição nem exclusão de compras).

### Session 2026-12-05

- Q: Ao registrar uma compra válida, quando o `valor_venda` do produto deve ser recalculado pela margem da categoria? → A: Sempre recalcular `valor_venda` pela margem de lucro da categoria em toda compra válida registrada, mesmo quando o `valor_unitario` for igual ao `valor_compra` anterior ou quando o produto possuía `valor_venda` ajustado manualmente na Spec 002.
- Q: Se uma compra for registrada com data retroativa (anterior à última compra já existente para aquele produto), qual critério de precedência deve valer? → A: Sempre atualizar utilizando o `valor_unitario` da compra recém-registrada, respeitando a ordem de registro, independentemente da data informada na compra.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Atualizar custo e preço de venda do produto ao registrar uma compra (Priority: P1)

Como usuário autenticado que registra uma compra, quero que cada produto comprado tenha seu valor de compra atualizado pelo valor unitário da operação e seu valor de venda recalculado de acordo com a margem de lucro da sua categoria, para que o cadastro de produtos reflita imediatamente o custo real e o preço de venda coerente.

**Why this priority**: É o objetivo central da Spec 006. Hoje o registro da compra atualiza apenas o valor de compra e o estoque, deixando o valor de venda desatualizado em relação ao novo custo e à margem da categoria.

**Independent Test**: Pode ser testado registrando uma compra válida com um ou mais produtos de categorias com margens conhecidas e verificando que cada produto comprado teve seu `valor_compra` substituído pelo `valor_unitario` da compra (sem média aritmética) e seu `valor_venda` atualizado exatamente conforme `valor_compra × (1 + margem_lucro / 100)` ao centavo, enquanto produtos fora da compra permanecem inalterados.

**Acceptance Scenarios**:

1. **Given** um produto cadastrado com `valor_compra` R\$ 10,00, `valor_venda` R\$ 12,00 e vinculado a uma categoria com margem de lucro de 20,00%, **When** uma compra válida é registrada contendo esse produto com `valor_unitario` R\$ 15,00, **Then** o produto passa a ter `valor_compra` R\$ 15,00 e `valor_venda` R\$ 18,00 (sem calcular média entre R\$ 10,00 e R\$ 15,00).
2. **Given** uma compra válida com múltiplos produtos pertencentes a categorias com margens distintas (incluindo margem 0,00% e valores que exigem arredondamento de centavos), **When** a compra é registrada, **Then** cada produto tem seu `valor_compra` substituído pelo respectivo `valor_unitario` do item e seu `valor_venda` calculado com precisão de centavos conforme a margem da sua própria categoria.
3. **Given** um produto com `valor_compra` R\$ 10,00, margem da categoria de 20,00% e `valor_venda` previamente definido manualmente como R\$ 19,00, **When** uma compra válida é registrada com `valor_unitario` R\$ 10,00 (mesmo custo anterior), **Then** `valor_compra` permanece R\$ 10,00 e `valor_venda` é recalculado para R\$ 12,00 conforme a margem vigente da categoria.
4. **Given** um produto cadastrado que NÃO faz parte dos itens da compra registrada, **When** a compra é concluída, **Then** seus valores de compra e venda permanecem inalterados.

---

### User Story 2 - Manter consistência em compras sucessivas do mesmo produto (Priority: P2)

Como usuário autenticado, quero que novas compras do mesmo produto ao longo do tempo atualizem o valor de compra para o valor praticado na operação recém-registrada e mantenham o valor de venda coerente com a margem da categoria, sem acumular médias nem aplicar atualizações duplicadas.

**Why this priority**: Compras recorrentes do mesmo produto com variação de preço (aumento, redução ou lançamento com data retroativa) são rotina operacional e validam a previsibilidade da regra sem média aritmética nem duplicidade.

**Independent Test**: Pode ser testado registrando compras consecutivas para o mesmo produto com valores unitários distintos (subindo, descendo e com data retroativa) e conferindo que, após cada compra, o produto reflete exclusivamente o valor da compra recém-registrada e o preço de venda recalculado pela margem da categoria.

**Acceptance Scenarios**:

1. **Given** um produto cuja primeira compra foi registrada com `valor_unitario` R\$ 100,00 (margem 30,00%, `valor_venda` R\$ 130,00), **When** uma segunda compra válida do mesmo produto é registrada com `valor_unitario` R\$ 80,00, **Then** o produto passa a ter `valor_compra` R\$ 80,00 e `valor_venda` R\$ 104,00 (sem média entre R\$ 100,00 e R\$ 80,00).
2. **Given** um produto com compra já registrada na data `2026-12-05` a R\$ 80,00, **When** uma nova compra válida é registrada em seguida com data retroativa `2026-11-20` e `valor_unitario` R\$ 90,00 (margem 30,00%), **Then** o produto assume `valor_compra` R\$ 90,00 e `valor_venda` R\$ 117,00 seguindo estritamente a ordem de registro.
3. **Given** um produto atualizado por uma compra válida, **When** a compra é consultada posteriormente, **Then** a atualização financeira não é reaplicada fora do momento do registro da compra.

---

### User Story 3 - Garantir integridade transacional e rejeição de compras inválidas (Priority: P3)

Como usuário autenticado, quero que falhas de validação ou falhas internas durante o registro da compra ou a atualização financeira do produto não deixem alterações parciais no cadastro de produtos, nas compras, nos itens ou nas contas a pagar.

**Why this priority**: Uma compra altera múltiplos agregados financeiros e de estoque simultaneamente; qualquer atualização parcial corromperia os preços, o estoque e o financeiro do sistema.

**Independent Test**: Pode ser testado tentando registrar compras inválidas (valor unitário menor ou igual a zero, mais de duas casas decimais, produto inexistente, produto repetido, divergência de parcelas) e também simulando uma falha durante a atualização financeira de um produto dentro da transação da compra, verificando reversão integral de todos os registros.

**Acceptance Scenarios**:

1. **Given** uma tentativa de registro de compra com dados inválidos (como valor unitário zero, negativo, com mais de duas casas decimais ou itens inválidos), **When** a operação é submetida, **Then** a compra não é criada e `valor_compra` e `valor_venda` dos produtos permanecem exatamente como antes.
2. **Given** uma compra válida com múltiplos itens em que ocorre uma falha durante a atualização financeira de um dos produtos, **When** o erro acontece dentro da operação, **Then** a compra, seus itens, as atualizações de custo/venda/estoque de todos os produtos e as contas a pagar são integralmente revertidos.

### Edge Cases

- Categoria com margem de lucro igual a `0,00%`: `valor_venda` deve resultar igual ao novo `valor_compra` (ex.: custo R\$ 25,50 e margem 0,00% → venda R\$ 25,50).
- Arredondamento monetário com fração de meio centavo: ex.: `valor_unitario` R\$ 0,05 com margem 30,00% (`0,065`) deve arredondar meio centavo para cima resultando em R\$ 0,07, mantendo total consistência com a regra da Spec 001.
- Valores unitários altos dentro do limite decimal do cadastro (até R\$ 9.999.999.999,99) não devem sofrer perda de precisão por ponto flutuante.
- Produto com `valor_venda` anteriormente ajustado manualmente na Spec 002 ou compra com `valor_unitario` igual ao `valor_compra` anterior: `valor_venda` é sempre recalculado pela margem da categoria vigente.
- Registro de compra com data retroativa: prevalece sempre a ordem de registro da operação, aplicando o `valor_unitario` da compra recém-salva.
- Produto sem categoria válida vinculada ou tentativa de atualização com item não persistido/valor unitário inválido deve falhar sem alterar dados e reverter a transação da compra.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Ao registrar uma compra válida e persistida, o sistema DEVE atualizar o `valor_compra` de cada produto presente nos itens da compra para o respectivo `valor_unitario` registrado no item, sem calcular média aritmética com valores anteriores.
- **FR-002**: Ao atualizar os dados financeiros de um produto em decorrência de uma compra, o sistema DEVE calcular o novo `valor_venda` reutilizando a fórmula oficial de margem da categoria vinculada ao produto (`valor_compra × (1 + margem_lucro / 100)`), com arredondamento de meio centavo para cima e precisão decimal exata sem ponto flutuante.
- **FR-003**: O recálculo de `valor_venda` pela margem da categoria DEVE ocorrer em toda compra válida registrada para cada produto presente nos itens, inclusive quando o `valor_unitario` for igual ao `valor_compra` anterior ou quando o produto possuía `valor_venda` editado manualmente anteriormente.
- **FR-004**: Em compras sucessivas do mesmo produto, a atualização de `valor_compra` e `valor_venda` DEVE seguir a ordem de registro das compras, aplicando sempre o `valor_unitario` da compra recém-registrada independentemente da data informada na compra.
- **FR-005**: A atualização financeira dos produtos DEVE ocorrer de forma atômica dentro da mesma transação do registro da compra, garantindo que qualquer falha reverta integralmente a compra, os itens da compra, os valores financeiros dos produtos, o estoque e as contas a pagar.
- **FR-006**: A atualização financeira DEVE ser executada exatamente uma vez por item de produto efetivamente persistido na compra, sem duplicidade de atualizações e sem modificar produtos que não pertençam aos itens da compra.
- **FR-007**: Compras rejeitadas pela validação ou não persistidas NÃO DEVEM alterar `valor_compra`, `valor_venda` nem qualquer outro dado de produtos.
- **FR-008**: A atualização financeira do produto após compra DEVE preservar integralmente os demais efeitos já estabelecidos na compra (registro de itens, cálculo do valor total, incremento da quantidade em estoque e geração de contas a pagar) e a regra de recálculo ao alterar margem de categoria (Spec 001).
- **FR-009**: O sistema DEVE validar que o valor unitário utilizado na atualização financeira é estritamente positivo e possui no máximo duas casas decimais, impedindo persistência de valores financeiros inválidos.
- **FR-010**: O escopo desta feature DEVE permanecer restrito à atualização financeira do produto (`valor_compra` e `valor_venda`) após compra e sua integração atômica com o módulo de compras, sem criar novas telas de CRUD, sem implementar baixa de contas a pagar (Spec 007), sem alterar a regra de entrada de estoque (Spec 008) e sem implementar vendas (Specs 010–012).

### Key Entities *(include if feature involves data)*

- **Produto** *(Spec 002)*: Possui `valor_compra`, `valor_venda`, `quantidade_estoque` e vínculo obrigatório com uma `Categoria`; tem seus atributos financeiros atualizados quando aparece em um item de compra persistida.
- **Categoria** *(Spec 001)*: Possui `margem_lucro` percentual utilizada como fonte única da regra de composição do `valor_venda` do produto.
- **Compra** *(Spec 005)*: Operação de aquisição contendo documento, fornecedor, data, forma de pagamento, valor total e coleção de itens; dispara a atualização financeira dos produtos dentro de sua transação.
- **Item da Compra** *(Spec 005)*: Vínculo único entre `Compra` e `Produto` contendo `quantidade`, `valor_unitario` (base da atualização de `valor_compra`) e `valor_total`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das compras válidas registradas, todos os produtos incluídos nos itens têm `valor_compra` igual ao `valor_unitario` do respectivo item (sem média aritmética) e `valor_venda` coerente ao centavo com a margem da categoria.
- **SC-002**: Em 100% das compras válidas, nenhum produto fora dos itens da compra sofre alteração em `valor_compra` ou `valor_venda`.
- **SC-003**: Em 100% das tentativas de compra com dados inválidos ou falhas simuladas durante a atualização de produto, ocorre reversão integral sem persistência parcial em compra, itens, produtos ou contas a pagar.
- **SC-004**: 100% dos cálculos financeiros de atualização de preço após compra preservam precisão exata ao centavo em casos de arredondamento (incluindo margem 0,00% e frações de meio centavo).
- **SC-005**: 100% dos testes existentes dos módulos dependentes (Categorias, Produtos, Fornecedores, Formas de Pagamento, Compras e Autenticação) continuam passando sem regressões após a integração da Spec 006.

## Assumptions

- As Specs `001-categorias`, `002-produtos` e `005-compras` já estão implementadas e integradas na base atual da branch `feature/006-atualizacao-produto-compra`.
- A fórmula de composição do preço de venda a partir da margem da categoria (`valor_compra × (1 + margem_lucro / 100)`, arredondamento meio centavo para cima) já está clarificada na Spec 001 e constitui a única regra vigente de margem no projeto.
- Não é necessária criação de novas tabelas, novas colunas nem novas telas para atender a Spec 006, pois todos os campos envolvidos (`produto.valor_compra`, `produto.valor_venda`, `categoria.margem_lucro`, `item_compra.valor_unitario`) já existem no esquema atual.
- Como a Spec 005 não possui fluxo de edição ou exclusão de compras, o único ponto de entrada para atualização financeira pós-compra é o registro de uma nova compra.
