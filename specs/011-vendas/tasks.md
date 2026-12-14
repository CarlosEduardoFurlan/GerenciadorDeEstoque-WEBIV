# Tarefas — Vendas e e-mail

## Fase 1 — Preparação

- [X] T001 Verificar branch, `specs/011-vendas/quickstart.md`, dependências, `.gitignore` e suíte na versão base.

## Fase 2 — Fundação

- [X] T002 Criar migrations de `venda`, `item_venda` e `conta_receber` em `database/migrations/2026_12_13_00001{1,2,3}_create_{venda,item_venda,conta_receber}_table.php` (FR-003, FR-005, FR-006, FR-009).
- [X] T003 Adicionar entidades e relações em `app/Models/Venda.php`, `app/Models/ItemVenda.php` e `app/Models/ContaReceber.php` (FR-003, FR-005, FR-008).

## Fase 3 — US1: registrar venda (P1)

**Verificação independente** Confirme uma venda com dois produtos e três parcelas. Confira saldos, contas e repetição segura do mesmo formulário.

- [X] T004 [US1] Cobrir fluxos válidos, validação, saldo, repetição, limites e rollback em `tests/Feature/VendaTest.php` (FR-002, FR-003, FR-004, FR-005, FR-006, SC-001, SC-002).
- [X] T005 [US1] Validar cabeçalho e itens em `app/Http/Requests/VendaRequest.php` (FR-002).
- [X] T006 [US1] Implementar idempotência, preço do cadastro, débito condicional e parcelas em `app/Services/RegistrarVendaService.php` (FR-003, FR-004, FR-005, FR-006).
- [X] T007 [US1] Conectar formulário, registro e retorno de erros em `routes/web.php`, `app/Http/Controllers/VendaController.php` e `resources/views/vendas/form.blade.php` e `_item.blade.php` (FR-001, FR-002, FR-006).

## Fase 4 — US2: enviar confirmação (P1)

**Verificação independente** Processe uma tarefa confirmada e confira destinatário e conteúdo. Simule rollback e falha de transporte.

- [X] T008 [US2] Adicionar cobertura da fila, do conteúdo, do snapshot e da recuperação em `tests/Feature/VendaTest.php` (FR-006, FR-007, SC-002, SC-003).
- [X] T009 [US2] Criar confirmação em `app/Mail/VendaRegistrada.php` e `resources/views/emails/venda-registrada.blade.php` (FR-007).
- [X] T010 [US2] Persistir tarefa de envio na mesma transação em `config/queue.php` e `app/Services/RegistrarVendaService.php` e indicar o enfileiramento em `app/Http/Controllers/VendaController.php` (FR-006, FR-007).

## Fase 5 — US3: consultar vendas (P2)

**Verificação independente** Acesse a lista com 11 vendas, abra um detalhe, altere o preço do catálogo e tente excluir os vínculos.

- [X] T011 [US3] Cobrir autenticação, estado vazio, paginação, histórico e vínculos em `tests/Feature/VendaTest.php` (FR-001, FR-008, FR-009, SC-004).
- [X] T012 [US3] Concluir listagem e detalhe em `app/Http/Controllers/VendaController.php`, `routes/web.php` e `resources/views/vendas/{index,show}.blade.php` e publicar o acesso em `resources/views/template.blade.php` (FR-001, FR-008).
- [X] T013 [US3] Tratar exclusão de produto e forma referenciados em `app/Http/Controllers/{Produto,FormaPagamento}Controller.php`, com relações em `app/Models/{Produto,FormaPagamento}.php`. Validar proteção já existente de cliente no esquema real em `tests/Feature/ClienteTest.php` (FR-009).

## Fase 6 — Validação

- [X] T014 Validar migrations e roteiro em `specs/011-vendas/quickstart.md`. Executar testes de vendas e suíte integral, compilação Vite e checagem do diff.

## Dependências

Preparação → Fundação → US1 → US2 → US3 → Validação. Os testes de cada história precedem seu código. Registre o fluxo principal antes da integração de e-mail e depois confira as consultas e a proteção dos vínculos.
