# Feature Specification: Contas a Receber e Relatório

**Feature Branch**: `feature/012-contas-receber`
**Created**: 2026-12-13
**Status**: Implementada — integração validada com a Spec 011.

## Dependencies and Scope

A Spec 011 é responsável pelo registro da venda, geração das parcelas e schema de `ContaReceber`, `Venda` e relacionamentos. A geração ocorre em `RegistrarVendaService::executar()` na transação da venda. A Spec 012 consome contas geradas; não cria vendas nem duplica parcelas.

`conta_receber` não possui coluna `situacao`; a presença de `data_pagamento` é a fonte de verdade para determinar pagamento.

## Clarifications and Decisions

- Baixa segue o padrão da Spec 007: data de calendário obrigatória, igual ou anterior à data atual; baixa integral e única.
- Relatório filtra por `venda.data`, início e fim inclusivos.
- Conta paga tem `data_pagamento` preenchida. Conta não paga vencida tem `data_vencimento` anterior a hoje; vencimento hoje entra em não pagos a vencer, conforme a interpretação adotada para parcelas ainda no último dia do prazo.
- Totais somam valores das parcelas com precisão de centavos. A regra de baixa segue o precedente da Spec 007; o vencimento hoje é classificado como não pago a vencer.

## User Stories

### US1 — Consultar contas a receber (P1)
Como usuário autenticado, quero consultar parcelas de venda para acompanhar vencimentos, pagamentos e clientes.

1. Com parcelas existentes, a listagem apresenta documento, cliente, venda, vencimento, valor e data de pagamento quando houver.
2. Com 11 ou mais parcelas, exibe até 10 por página, ordenadas por vencimento e ID crescentes.
3. Sem parcelas, apresenta estado vazio claro.
4. Visitantes são encaminhados ao login ao acessar listagem, baixa ou relatório.

### US2 — Dar baixa em parcela (P1)
Como usuário autenticado, quero registrar o recebimento integral de uma parcela.

1. Parcela sem pagamento aceita primeira baixa com data válida até hoje.
2. Data ausente, inválida ou futura é rejeitada sem alterar a parcela.
3. Segunda tentativa preserva a data original e informa que já foi recebida.
4. Parcela inexistente retorna 404.

### US3 — Relatório por período da venda (P1)
Como usuário autenticado, quero filtrar parcelas pela data da venda e ver totais pagos, não pagos vencidos e não pagos a vencer.

1. Intervalo válido inclui vendas com data igual ao início ou ao fim.
2. Relatório separa parcelas pagas, não pagas vencidas e não pagas a vencer.
3. Vencimento hoje é não pago a vencer; parcela paga fica no grupo pago mesmo se venceu.
4. Grupo sem parcelas totaliza zero.
5. Datas inválidas ou início após fim geram erro de formulário.
6. Detalhes paginam em 10 linhas; totais continuam abrangendo o período inteiro.

## Edge Cases

O período usa data da venda, não vencimento ou recebimento. Falha na baixa mantém a parcela sem pagamento. Recebimento parcial, estorno e baixa repetida ficam fora. Não criar migration ou coluna antes de confirmar a Spec 011.

## Functional Requirements

- **FR-001**: Consultar contas geradas pela Spec 011 e exibir `documento`, cliente, venda, `data_vencimento`, `valor` e `data_pagamento`.
- **FR-002**: Exigir autenticação, ordenar por vencimento/ID crescentes e paginar 10 contas.
- **FR-003**: Permitir primeira baixa integral com data válida obrigatória, igual ou anterior a hoje.
- **FR-004**: Baixa é única e preserva pagamento anterior; rejeitar datas inválidas sem alterar a parcela.
- **FR-005**: Filtrar relatório por datas inicial/final inclusivas de `venda.data` e validar o intervalo.
- **FR-006**: Somar valores em três grupos: pago (`data_pagamento` preenchida), não pago vencido (sem pagamento e vencimento anterior a hoje), não pago a vencer (sem pagamento e vencimento hoje ou posterior).
- **FR-007**: Totais abrangem todas as parcelas do período, preservam centavos e não usam `FLOAT`.
- **FR-008**: Detalhes do relatório paginam em 10 registros e preservam filtros.
- **FR-009**: Rotas exigem autenticação; conta inexistente retorna 404.
- **FR-010**: Não criar venda nem geração de parcelas, responsabilidade da Spec 011.

## Success Criteria

- **SC-001**: Baixa de uma parcela não altera outras.
- **SC-002**: Data inválida ou baixa repetida preserva valores persistidos.
- **SC-003**: Relatório considera exatamente vendas no intervalo inclusivo.
- **SC-004**: Cada parcela elegível aparece num único grupo e os totais correspondem às somas das parcelas.
- **SC-005**: Paginação mostra até 10 detalhes por página sem alterar os totais globais.
