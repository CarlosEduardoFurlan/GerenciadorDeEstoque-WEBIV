# Feature Specification: Entrada no Estoque após Compra

**Feature Branch**: `feature/008-entrada-estoque`

**Created**: 2026-11-30

**Status**: Clarificada — dependências integradas

**Input**: User description: "Ao salvar uma compra, acrescentar ao estoque de cada produto a quantidade registrada nos itens da compra, sem duplicar compra, produtos, atualização de custo ou contas a pagar."

## Clarifications

### Session 2026-11-30

- Q: Depois que uma compra atualiza o estoque, o que deve acontecer se ela for editada ou excluída? → A: O estoque só muda ao criar a compra; edição e exclusão ainda não foram definidas.
- Q: Se o mesmo produto aparecer em mais de um item da compra, como tratar a divergência com a validação e a restrição únicas da Spec 005? → A: Manter a restrição da Spec 005; uma compra não pode repetir produtos.
- Q: Qual é o tipo e a precisão definidos para as quantidades nas Specs 002 e 005? → A: Quantidades inteiras; `produto.quantidade_estoque` é `unsignedInteger` e `item_compra.quantidade` é inteiro positivo.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Registrar entrada dos itens comprados (Priority: P1)

Como responsável pelo registro de compras, quero que as quantidades dos produtos sejam acrescentadas ao estoque quando uma compra for registrada, para que o estoque reflita as unidades recebidas.

**Why this priority**: A atualização de estoque após a compra é a responsabilidade central da Spec 008 e requisito explícito do professor.

**Independent Test**: Registrar uma compra com um produto e conferir que o estoque final corresponde ao estoque anterior acrescido da quantidade comprada.

**Acceptance Scenarios**:

1. **Given** um produto com estoque atual conhecido e uma compra válida contendo esse produto, **When** a compra for confirmada, **Then** o estoque do produto aumenta pela quantidade informada no item.
2. **Given** uma compra válida com vários produtos, **When** a compra for confirmada, **Then** o estoque de cada produto aumenta pela quantidade correspondente ao seu item.
3. **Given** que o processamento da compra falha antes de ser concluído, **When** a operação termina, **Then** compra e quantidades de estoque permanecem consistentes, sem entrada parcial.

### User Story 2 - Preservar o estoque dos produtos não comprados (Priority: P2)

Como responsável pelo estoque, quero que somente produtos presentes nos itens confirmados da compra recebam acréscimo.

**Why this priority**: Evita que a entrada vinculada a uma compra altere saldos de produtos sem relação com ela.

**Independent Test**: Registrar uma compra com parte dos produtos cadastrados e comparar antes e depois os saldos dos produtos incluídos e não incluídos.

**Acceptance Scenarios**:

1. **Given** produtos comprados e outros não incluídos na compra, **When** a compra for confirmada, **Then** apenas os produtos incluídos recebem alteração de estoque.

### Edge Cases

- A falha durante o registro não pode deixar compra salva sem as atualizações de estoque correspondentes, nem atualizar somente parte dos produtos.
- Não há regra definida para edição ou exclusão de uma compra confirmada; a entrada de estoque desta Spec ocorre somente na criação da compra.
- A Spec 005 rejeita mais de uma linha do mesmo produto por compra e a tabela `item_compra` impõe unicidade em (`compra_id`, `produto_id`); esta feature preserva essa regra.
- `quantidade_estoque` é inteira não negativa (`unsignedInteger`); a quantidade de cada item de compra é inteira positiva.
- Se o acréscimo ultrapassar o limite de `unsignedInteger`, a compra deve falhar integralmente sem persistir estoque ou efeitos parciais.
- Não se define nesta Spec a atualização de `valor_compra` nem a geração de contas a pagar.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Ao confirmar o registro de uma compra, o sistema DEVE acrescentar ao estoque de cada produto a quantidade informada no item correspondente.
- **FR-002**: O sistema DEVE processar todos os itens da compra, atualizando individualmente cada produto envolvido.
- **FR-003**: Produtos não presentes nos itens da compra NÃO DEVEM ter seu estoque alterado por essa compra.
- **FR-004**: A confirmação da compra e os acréscimos de estoque correspondentes DEVEM manter consistência integral; uma falha não pode deixar atualização parcial.
- **FR-005**: A entrada de estoque DEVE ocorrer quando uma compra for criada. Não há regra definida para edição ou exclusão de compras confirmadas; esses comportamentos permanecem fora desta Spec até decisão do professor ou do grupo.
- **FR-006**: A entrada DEVE respeitar a validação da Spec 005, que permite somente uma linha por produto em cada compra; esta feature não deve alterar essa regra nem a restrição única de `item_compra`.
- **FR-007**: A atualização DEVE usar quantidades inteiras compatíveis com `produto.quantidade_estoque` (`unsignedInteger`) e `item_compra.quantidade` (inteiro positivo), conforme as Specs 002 e 005.
- **FR-008**: Esta feature DEVE limitar-se à entrada de estoque após compra, sem criar ou duplicar o cadastro de compras, o CRUD de produtos, a atualização de `valor_compra`, contas a pagar, vendas ou saída de estoque.
- **FR-009**: A atualização DEVE ser integrada ao fluxo de confirmação da compra definido pela Spec 005, sem duplicar a lógica em vários Controllers e participando da mesma transação.
- **FR-010**: A entrada NÃO DEVE exceder o limite de `unsignedInteger` do estoque; uma quantidade que cause overflow DEVE falhar dentro da transação da compra.

### Key Entities *(include if feature involves data)*

- **Compra**: Operação já registrada pela responsabilidade da Spec 005, contendo itens com produto e quantidade.
- **Item da Compra**: Linha da compra que associa um produto à quantidade adquirida.
- **Produto**: Cadastro existente, mantido pela Spec 002, cuja quantidade em estoque é acrescida pela entrada confirmada.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Para toda compra confirmada, cada produto incluído termina com estoque igual ao saldo anterior acrescido da quantidade recebida, respeitando o tipo e a precisão definidos pela Spec 002.
- **SC-002**: Nenhum produto que não esteja incluído na compra tem seu estoque alterado por ela.
- **SC-003**: Em todas as falhas cobertas, compra e estoque permanecem consistentes e não existe atualização parcial entre os itens.
- **SC-004**: Compras com múltiplos itens têm o estoque final correto para 100% dos produtos envolvidos.
- **SC-005**: Uma entrada que excederia o limite inteiro é rejeitada sem atualizar parcialmente a compra ou os produtos.

## Assumptions

- O requisito vigente do professor determina atualização de estoque ao salvar uma compra.
- O registro da compra e seu fluxo principal são responsabilidade da Spec 005.
- O modelo e os campos de produto são responsabilidade da Spec 002.
- Atualização do custo de compra é responsabilidade da Spec 006; contas a pagar são responsabilidade da Spec 007.
- A Spec 005 valida produtos distintos por compra; a Spec 008 mantém esse contrato.
- Os tipos de quantidade são os definidos pelas Specs 002 e 005; esta feature não altera schema nem validação de compra.

