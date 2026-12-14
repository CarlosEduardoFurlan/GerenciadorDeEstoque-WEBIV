# Tasks: Clientes

**Input**: Design documents from `specs/010-clientes/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/routes-and-ui.md`, `quickstart.md`

**Tests**: Testes automatizados Laravel/PHPUnit (Unit e Feature) são obrigatórios pela Spec, pelo Plan e pela solicitação do usuário.

**Organization**: Tasks são agrupadas por user story para permitir implementação incremental, rastreabilidade aos requisitos (`FR-001`–`FR-010`, `NFR-001`–`NFR-003`) e testes independentes.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Pode executar em paralelo quando atua em arquivo diferente sem dependência incompleta.
- **[Story]**: Mapeia a tarefa à user story correspondente (`[US1]`, `[US2]`, `[US3]`, `[US4]`).
- Todos os itens informam o caminho exato do arquivo e a rastreabilidade aos requisitos.

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Preparar a integração da feature com o layout compartilhado e as rotas autenticadas existentes sem afetar outros módulos.

- [X] T001 Revisar rotas autenticadas existentes preservando Categorias, Produtos, Compras, Contas a Pagar, Formas de Pagamento e Fornecedores ao preparar o grupo de rotas de clientes em `routes/web.php` (`FR-009`, `FR-010`)
- [X] T002 [P] Adicionar item de navegação autenticado `Clientes` protegido com `@if (Route::has('clientes.index'))` preservando links existentes em `resources/views/template.blade.php` (`FR-009`, `NFR-002`)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Criar persistência SQLite e o Model Eloquent `Cliente` que bloqueiam todas as histórias.

**⚠️ CRITICAL**: Nenhuma user story pode ser concluída antes desta fase.

- [X] T003 Criar migration da tabela `cliente` com `id` (PK), `nome` (`string(255)`, obrigatório, indexado), `documento` (`string(30)`, obrigatório, sem `unique`), `email` (`string(255)`, obrigatório, sem `unique`), `endereco` (`string(255)`, obrigatório), `telefone` (`string(30)`, obrigatório) e `timestamps` em `database/migrations/2026_12_12_000010_create_cliente_table.php` (`FR-001`, `FR-002`, `FR-003`, `FR-010`)
- [X] T004 [P] Criar model `Cliente` com `$table = 'cliente'` e `$fillable = ['nome', 'documento', 'email', 'endereco', 'telefone']`, sem antecipar relacionamentos de models inexistentes das Specs 011/012, em `app/Models/Cliente.php` (`FR-001`, `FR-010`, `NFR-003`)

**Checkpoint**: Tabela `cliente` e model `Cliente` prontos para as histórias.

---

## Phase 3: User Story 1 - Cadastrar cliente (Priority: P1) 🎯 MVP

**Goal**: Permitir o cadastro autenticado de clientes com validação estrita dos 5 campos obrigatórios (sem unicidade em `documento`/`email` e sem validação algorítmica de CPF/CNPJ), mensagens em português e preservação dos dados preenchidos em caso de erro.

**Independent Test**: Cadastrar cliente válido; cadastrar segundo cliente com mesmo `documento` e `email` confirmando aceitação; enviar campos vazios, e-mail inválido e textos acima do limite confirmando rejeição sem persistência e preservação de `old()`.

### Tests for User Story 1

- [X] T005 [P] [US1] Criar testes unitários validando configuração do model `Cliente` (`$table === 'cliente'`, `$fillable`) e regras de validação de `ClienteRequest` em `tests/Unit/ClienteTest.php` (`FR-001`, `FR-002`, `FR-003`, `FR-004`)
- [X] T006 [US1] Criar testes Feature de cadastro válido, aceitação de `documento`/`email` repetidos e rejeição de campos vazios, e-mail malformado e excesso de caracteres (`>255` e `>30`) com mensagens em português e preservação de `old()` em `tests/Feature/ClienteTest.php` (`FR-001`, `FR-002`, `FR-003`, `FR-004`, `FR-005`, `SC-002`)

### Implementation for User Story 1

- [X] T007 [US1] Implementar `ClienteRequest` com regras (`nome`: `required|string|max:255`, `documento`: `required|string|max:30`, `email`: `required|string|email:rfc|max:255`, `endereco`: `required|string|max:255`, `telefone`: `required|string|max:30`), mensagens em português e `attributes()` em `app/Http/Requests/ClienteRequest.php` (`FR-002`, `FR-003`, `FR-004`, `FR-005`, `NFR-001`)
- [X] T008 [US1] Implementar `create` e `store` com redirecionamento e flash `Cliente cadastrado com sucesso.` em `app/Http/Controllers/ClienteController.php` (`FR-001`, `FR-007`)
- [X] T009 [P] [US1] Criar parcial de formulário com os 5 campos obrigatórios (`nome`, `documento`, `email`, `endereco`, `telefone`), atributos `maxlength`/`required`, erros inline (`is-invalid`/`invalid-feedback`) e preservação de `old()` em `resources/views/clientes/_form.blade.php` (`FR-001`, `FR-005`, `NFR-002`)
- [X] T010 [US1] Criar página de formulário reutilizável para cadastro/edição usando `_form.blade.php` e `@csrf` em `resources/views/clientes/form.blade.php` (`FR-001`, `NFR-002`)
- [X] T011 [US1] Registrar rotas autenticadas `clientes.create` (`GET /clientes/novo`) e `clientes.store` (`POST /clientes`) em `routes/web.php` (`FR-001`, `FR-009`)

**Checkpoint**: Cadastro de clientes validado no backend funciona de forma independente.

---

## Phase 4: User Story 2 - Consultar clientes (Priority: P2)

**Goal**: Listar clientes com paginação fixa de 10 em 10 registros ordenados por `nome` e `id`, exibir estado vazio claro e resumo em português, visualizar detalhes completos de um cliente e proteger todas as rotas por autenticação.

**Independent Test**: Verificar redirecionamento para `/login` em todas as 7 rotas sem sessão; verificar estado vazio; criar 11 clientes conferindo 10 ordenados por `nome` na página 1, resumo `Mostrando 1 a 10 de 11 resultados` e 1 na página 2; abrir `/clientes/{cliente}` conferindo todos os 6 atributos e `404` para ID inexistente.

### Tests for User Story 2

- [X] T012 [US2] Adicionar testes Feature de proteção por autenticação em todas as 7 rotas, estado vazio, ordenação alfabética por `nome`, paginação fixa de 10 em 10 com resumo em português, página de detalhes (`show`) e `404` para ID inexistente em `tests/Feature/ClienteTest.php` (`FR-006`, `FR-007`, `FR-009`, `SC-003`, `SC-004`)

### Implementation for User Story 2

- [X] T013 [US2] Implementar `index` (`Cliente::query()->orderBy('nome')->orderBy('id')->paginate(10)`) e `show` em `app/Http/Controllers/ClienteController.php` (`FR-006`, `FR-007`)
- [X] T014 [P] [US2] Criar listagem Bootstrap 5 com colunas (`ID`, `Nome`, `Documento`, `E-mail`, `Telefone`, `Ações`), estado vazio `Nenhum cliente cadastrado.`, resumo em português e paginação via `pagination.produtos` (`ariaLabel => 'Paginação de clientes'`) em `resources/views/clientes/index.blade.php` (`FR-006`, `NFR-002`)
- [X] T015 [P] [US2] Criar visualização detalhada exibindo `ID`, `Nome`, `Documento`, `E-mail`, `Endereço`, `Telefone` e ações `Editar`, `Excluir` e `Voltar` em `resources/views/clientes/show.blade.php` (`FR-007`, `NFR-002`)
- [X] T016 [US2] Registrar rotas autenticadas `clientes.index` (`GET /clientes`) e `clientes.show` (`GET /clientes/{cliente}`) em `routes/web.php` (`FR-006`, `FR-007`, `FR-009`)

**Checkpoint**: Consulta paginada, detalhes e controle de acesso funcionam de forma independente.

---

## Phase 5: User Story 3 - Alterar cliente (Priority: P3)

**Goal**: Permitir edição de clientes existentes preservando integridade em submissões inválidas e sem duplicar registros.

**Independent Test**: Editar um cliente existente com dados válidos verificando atualização sem duplicidade e flash de sucesso; enviar edição inválida verificando preservação do registro anterior e dos valores preenchidos.

### Tests for User Story 3

- [X] T017 [US3] Adicionar testes Feature de edição válida (sem duplicidade e com mensagem `Cliente atualizado com sucesso.`), edição inválida mantendo registro original intacto e `404` ao editar ID inexistente em `tests/Feature/ClienteTest.php` (`FR-001`, `FR-005`, `FR-007`, `SC-002`)

### Implementation for User Story 3

- [X] T018 [US3] Implementar `edit` e `update` em `app/Http/Controllers/ClienteController.php` (`FR-001`, `FR-007`)
- [X] T019 [US3] Confirmar suporte a edição (`@method('PUT')`, título `Editar cliente` e ação `clientes.update`) em `resources/views/clientes/form.blade.php` (`FR-001`, `NFR-002`)
- [X] T020 [US3] Registrar rotas autenticadas `clientes.edit` (`GET /clientes/{cliente}/editar`) e `clientes.update` (`PUT /clientes/{cliente}`) em `routes/web.php` (`FR-001`, `FR-009`)

**Checkpoint**: Cadastro, consulta e alteração completos e consistentes.

---

## Phase 6: User Story 4 - Excluir cliente (Priority: P4)

**Goal**: Permitir exclusão confirmada de clientes sem vínculos e bloquear defensivamente a exclusão quando tabelas futuras (`venda` ou `conta_receber`) existirem com registros vinculados ao cliente.

**Independent Test**: Excluir cliente sem vínculos confirmando remoção e mensagem de sucesso; simular tabelas temporárias `venda` e `conta_receber` nos testes com registros apontando para `cliente_id` confirmando bloqueio da exclusão, preservação do cliente e mensagem amigável `error`.

### Tests for User Story 4

- [X] T021 [US4] Adicionar testes Feature de exclusão bem-sucedida sem vínculos, `404` para ID inexistente e bloqueio defensivo quando existir vínculo simulado em `venda` ou `conta_receber` (preservando o cliente e exibindo flash `error`) em `tests/Feature/ClienteTest.php` (`FR-008`, `SC-005`)

### Implementation for User Story 4

- [X] T022 [US4] Implementar `destroy` dentro de `DB::transaction()` verificando `Schema::hasTable($tabela)` e `Schema::hasColumn($tabela, 'cliente_id')` para `['venda', 'conta_receber']`, retornando flash `success` na exclusão ou `error` (`Este cliente possui registros vinculados e não pode ser excluído.`) quando houver vínculo em `app/Http/Controllers/ClienteController.php` (`FR-008`, `FR-010`, `NFR-001`)
- [X] T023 [US4] Confirmar formulário `DELETE` com `@csrf`, `@method('DELETE')` e confirmação explícita em `resources/views/clientes/index.blade.php` e `resources/views/clientes/show.blade.php` (`FR-008`, `NFR-002`)
- [X] T024 [US4] Registrar rota autenticada `clientes.destroy` (`DELETE /clientes/{cliente}`) em `routes/web.php` (`FR-008`, `FR-009`)

**Checkpoint**: CRUD completo com proteção defensiva para integração futura das Specs 011 e 012 concluído.

---

## Phase 7: Polish & Validação Final

**Purpose**: Validar migrations, estilo de código, testes automatizados completos, quickstart e convergência final.

- [X] T025 Executar `php artisan migrate` e `php artisan route:list --path=clientes` confirmando schema SQLite e as 7 rotas autenticadas (`FR-001`, `FR-009`)
- [X] T026 Executar verificação de sintaxe (`php -l`) e estilo (`php vendor/bin/pint --dirty --test`) em todos os arquivos PHP criados/modificados (`NFR-003`)
- [X] T027 Executar testes focados (`php artisan test --filter=ClienteTest`) e suíte completa (`php artisan test`) validando todos os cenários de `specs/010-clientes/quickstart.md` e ausência de regressões (`SC-001`–`SC-006`)
- [X] T028 Executar `/speckit-converge` verificando consistência final entre `spec.md`, `plan.md`, `tasks.md`, `constitution.md` e implementação real, registrando os resultados em `specs/010-clientes/tasks.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende da Phase 1; bloqueia todas as user stories.
- **US1 (Phase 3)**: depende da Phase 2 e entrega o MVP.
- **US2 (Phase 4)**: depende da Phase 2 e integra com registros da US1.
- **US3 (Phase 5)**: depende de `ClienteRequest`, `ClienteController` e `form.blade.php` da US1.
- **US4 (Phase 6)**: depende da listagem/detalhes da US2 e do `ClienteController`.
- **Polish (Phase 7)**: depende de todas as user stories concluídas.

### User Story Dependencies

```text
Setup → Foundational → US1 (MVP)
                     ├→ US2
                     └→ US3
US2 + US3 ────────────→ US4 → Polish
```

### Parallel Opportunities

- T002 pode executar em paralelo a T001.
- T004 pode executar em paralelo após definição de T003.
- T005 e T009 podem executar em paralelo a T007/T008 após contrato de campos fixado.
- T014 e T015 podem executar em paralelo após T013.

## Notes

- Não antecipar migrations, models, rotas ou regras das Specs 011 (Vendas) e 012 (Contas a Receber).
- Não criar índices `unique` em `documento` ou `email` e não adicionar validação algorítmica de CPF/CNPJ.
- Não editar arquivos em `specs/001-*` a `specs/009-*`.
- Não versionar `.specify/feature.json` nem `.env`.

## Validation Results

- **Migration SQLite**: `2026_12_12_000010_create_cliente_table` executada com sucesso (`20.98ms`).
- **Contrato de rotas (`php artisan route:list --path=clientes`)**: 7/7 rotas RESTful autenticadas registradas (`clientes.index`, `clientes.create`, `clientes.store`, `clientes.show`, `clientes.edit`, `clientes.update`, `clientes.destroy`).
- **Sintaxe PHP (`php -l`)**: 7/7 arquivos PHP sem erros.
- **Estilo (`php vendor/bin/pint --test`)**: aprovado (`passed`) em todos os arquivos PHP da Spec 010.
- **Suíte completa (`php artisan test`)**: **107/107 testes aprovados**, **745 assertions** (3.444 ms), incluindo 2 testes unitários e 8 testes Feature em `ClienteTest` e zero regressões nos demais módulos.
- **Quickstart (`specs/010-clientes/quickstart.md`)**: todos os 6 cenários cobertos e aprovados pelos testes automatizados.
- **Convergência (`$speckit-converge`)**: ✅ Converged — 10/10 requisitos funcionais (`FR-001`–`FR-010`), 3/3 requisitos não funcionais (`NFR-001`–`NFR-003`), 6/6 critérios de sucesso (`SC-001`–`SC-006`) e todos os 9 princípios da Constitution atendidos sem lacunas.
