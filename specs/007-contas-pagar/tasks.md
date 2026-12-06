# Tarefas — 007 Contas a pagar

## Fase 1 — Base e cenários

- [X] T001 Verificar os relacionamentos e as colunas existentes em `database/migrations/2026_12_01_000006_create_conta_pagar_table.php`, a geração em `app/Services/RegistrarCompraService.php` e a suíte original.
- [X] T002 [US1] Cobrir compra parcelada, centavos, lista vazia, ordenação e paginação em `tests/Feature/ContaPagarTest.php` (FR-001/002).
- [X] T003 [US2] Cobrir autenticação, conta inexistente, baixa, data inválida e baixa repetida em `tests/Feature/ContaPagarTest.php` (FR-003 a FR-006).

## Fase 2 — Consulta e baixa

- [X] T004 [US2] Definir os estados `Pendente` e `Paga` e gravar situação e data juntas apenas para parcela pendente sem data, em `app/Models/ContaPagar.php`. Usar o estado inicial compartilhado em `app/Services/RegistrarCompraService.php` (FR-001/005).
- [X] T005 [US2] Validar data obrigatória de calendário no formato `AAAA-MM-DD`, igual ou anterior a hoje, em `app/Http/Requests/BaixarContaPagarRequest.php` (FR-004).
- [X] T006 [US1] Consultar parcelas com fornecedor e compra, por vencimento e ID crescentes, com 10 registros por página, em `app/Http/Controllers/ContaPagarController.php`. Registrar a rota autenticada em `routes/web.php` (FR-002/006).
- [X] T007 [US2] Implementar formulário e envio de baixa, com tratamento de sucesso e repetição, em `app/Http/Controllers/ContaPagarController.php` e `routes/web.php` (FR-003 a FR-006).
- [X] T008 [US1] Criar `resources/views/contas_pagar/index.blade.php`, reutilizar `resources/views/pagination/produtos.blade.php` e integrar o menu em `resources/views/template.blade.php` (FR-002).
- [X] T009 [US2] Criar `resources/views/contas_pagar/baixa.blade.php` e integrar a ação e data de pagamento na listagem e em `resources/views/compras/show.blade.php` (FR-003/004).

## Fase 3 — Validação

- [X] T010 Executar os cenários de `specs/007-contas-pagar/quickstart.md`, a suíte inteira e o build Vite.

T001 a T003 antecedem a implementação. T004 e T005 preparam T007. T006 precede T008, e T007 e T008 precedem T009. T010 valida o fluxo completo.
