# Tasks: Spec 012 — Contas a Receber e Relatório

## Phase 1: Specify and Dependency Review

- [x] T001 Consolidar requisitos oficiais e identificar Spec 011 como dependência do modelo/geração.
- [x] T002 Revisar padrão de baixa, autenticação e paginação da Spec 007.
- [x] T003 Revisar Spec 011 integrada e registrar tabelas, campos, relações, rotas e transação.
- [x] T004 Confirmar que pagamento é derivado de `data_pagamento`; o schema não possui coluna de situação.
- [x] T005 Adotar vencimento hoje como não pago a vencer e data da baixa até hoje, alinhada à Spec 007.

## Phase 2: Plan, Checklist and Tasks

- [x] T006 Registrar plano, modelo conceitual, contrato web, quickstart e checklists.
- [x] T007 Atualizar plano/contratos após revisar a Spec 011 integrada.
- [x] T008 Analisar consistência Spec/Plan/Tasks após revisar o contrato 011.

## Phase 3: US1 — Consultar Contas a Receber

- [x] T009 Testar autenticação, estado vazio, vínculos, ordenação e paginação de 10.
- [x] T010 Consultar parcelas reutilizando ContaReceber da Spec 011.
- [x] T011 Criar listagem Blade com cliente, venda, vencimento, valor e data de pagamento.

## Phase 4: US2 — Baixa

- [x] T012 Testar baixa válida, datas inválidas/futuras, inexistente e reenvio.
- [x] T013 Validar data com Form Request compatível com Spec 007.
- [x] T014 Implementar baixa condicional sem alterar valor ou vencimento.
- [x] T015 Criar formulário, ações e mensagens de baixa.

## Phase 5: US3 — Relatório

- [x] T016 Testar filtro inclusivo, três grupos, vencimento hoje, período vazio e totais ao paginar.
- [x] T017 Validar intervalo e manter filtros na paginação.
- [x] T018 Calcular totais sem perda de centavos.
- [x] T019 Exibir totais e detalhes paginados em até 10 parcelas.

## Phase 6: Integration and Validation

- [x] T020 Integrar rotas/menu sem conflito com 011; exigir autenticação.
- [x] T021 Executar testes focados e suíte completa após integrar 011.
- [ ] T022 Executar quickstart manual na aplicação.
- [x] T023 Executar convergência Spec/Plan/Tasks e revisar diff.

## Dependency Review

Specs 004, 008, 010 e 011 estão integradas na branch. `ContaReceber` é criado por `RegistrarVendaService` dentro da transação de venda. A tabela não possui `situacao`; a coluna nullable `data_pagamento` define o grupo pago. A Spec 012 não cria migration nem geração de parcelas.
