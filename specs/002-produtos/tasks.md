# Tasks: Produtos

**Input**: Design documents from `specs/002-produtos/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/routes-and-ui.md`, `quickstart.md`

**Tests**: Testes automatizados Laravel/PHPUnit (Feature e Unit) são obrigatórios pela Spec, pelo Plan e pela solicitação do usuário.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Pode executar em paralelo quando atua em arquivo diferente sem dependência incompleta.
- **[Story]**: Mapeia a tarefa à user story correspondente (`[US1]`, `[US2]`, `[US3]`, `[US4]`).
- Todos os itens informam o caminho exato do arquivo.

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Preparar integração da Spec 002 com o layout compartilhado e as rotas autenticadas existentes.

- [X] T001 Revisar rotas autenticadas existentes e preparar registro dos endpoints de produtos sem afetar Categorias, Fornecedores ou Formas de Pagamento em `routes/web.php`
- [X] T002 [P] Adicionar item de navegação autenticado `Produtos` (`route('produtos.index')`) preservando os links existentes em `resources/views/template.blade.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Criar persistência SQLite, modelos Eloquent e relacionamento bidirecional com `Categoria` que bloqueiam todas as histórias.

**⚠️ CRITICAL**: Nenhuma user story pode ser concluída antes desta fase.

- [X] T003 Criar migration da tabela `produto` com `id`, `descricao` (`string(255)`, obrigatório, indexado), `valor_compra` (`decimal(12, 2)`), `valor_venda` (`decimal(12, 2)`), `categoria_id` (`foreignId` obrigatória referenciando `categoria.id` com `restrictOnDelete()` e índice explícito), `quantidade_estoque` (`unsignedInteger`, obrigatório), `arquivo` (`string(255)`, nullable) e `timestamps` em `database/migrations/2026_11_30_000002_create_produto_table.php`
- [X] T004 [P] Criar model `Produto` com `$table = 'produto'`, `$fillable`, casts (`valor_compra` e `valor_venda` como `decimal:2`, `quantidade_estoque` como `integer`), relacionamento `categoria(): BelongsTo`, helper `calcularValorVendaPorMargem()` reutilizando `AtualizarMargemCategoria::calcularPreco()` e helpers de inspeção de anexo (`possuiArquivo()`, `arquivoEhImagem()`, `nomeArquivo()`) em `app/Models/Produto.php`
- [X] T005 [P] Adicionar relacionamento inverso `produtos(): HasMany` em `app/Models/Categoria.php`
- [X] T006 Adequar `tests/Feature/CategoriaTest.php` para usar a tabela real `produto` da migration da Spec 002 (removendo colisão de `Schema::create('produto')` e informando `descricao` e `quantidade_estoque` nos inserts de integração)

**Checkpoint**: Schema `produto`, relacionamento `Produto ↔ Categoria` e compatibilidade com Spec 001 prontos.

---

## Phase 3: User Story 1 - Cadastrar produto (Priority: P1) 🎯 MVP

**Goal**: Permitir o cadastro autenticado de produtos com validação estrita de todos os campos e upload opcional de arquivo (JPG, JPEG, PNG, WEBP ou PDF até 2 MB) armazenado no disco `public` sem gerar arquivos órfãos em falhas.

**Independent Test**: Cadastrar produto válido com e sem anexo; enviar dados inválidos (campos vazios, valores <= 0, estoque negativo/decimal, categoria inexistente, arquivo `.txt` ou > 2 MB) e confirmar rejeição com preservação de input e sem persistência parcial nem arquivo órfão.

### Tests for User Story 1

- [X] T007 [P] [US1] Criar testes unitários para `Produto::calcularValorVendaPorMargem()`, `possuiArquivo()`, `arquivoEhImagem()`, `nomeArquivo()` e configuração do model em `tests/Unit/ProdutoTest.php`
- [X] T008 [US1] Criar testes de Feature de cadastro válido (com e sem upload usando `Storage::fake('public')`), alerta quando não há categorias e validação estrita de campos/arquivo sem persistir dados parciais nem arquivos órfãos em `tests/Feature/ProdutoTest.php`

### Implementation for User Story 1

- [X] T009 [US1] Implementar `ProdutoRequest` com regras estritas (`descricao`: `required|string|max:255`, `valor_compra` e `valor_venda`: `required|numeric|gt:0|max:9999999999.99|decimal:0,2`, `categoria_id`: `required|integer|exists:categoria,id`, `quantidade_estoque`: `required|integer|min:0`, `arquivo`: `nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048`, `remover_arquivo`: `nullable|boolean`) e mensagens em português em `app/Http/Requests/ProdutoRequest.php`
- [X] T010 [US1] Implementar `create` (carregando categorias ordenadas por `descricao`) e `store` (salvando arquivo em `Storage::disk('public')->store('produtos')` com limpeza em caso de exceção de persistência) em `app/Http/Controllers/ProdutoController.php`
- [X] T011 [P] [US1] Criar parcial de formulário com `descricao`, select `categoria_id` com `data-margem`, `valor_compra`, `valor_venda` com sugestão progressiva pela margem da categoria, `quantidade_estoque`, upload `arquivo` (`accept=".jpg,.jpeg,.png,.webp,.pdf"`), erros inline e preservação de `old()` em `resources/views/produtos/_form.blade.php`
- [X] T012 [US1] Criar página de formulário com `enctype="multipart/form-data"` e alerta para ausência de categorias em `resources/views/produtos/form.blade.php`
- [X] T013 [US1] Registrar rotas autenticadas `produtos.create` (`GET /produtos/novo`) e `produtos.store` (`POST /produtos`) em `routes/web.php`

**Checkpoint**: Cadastro de produtos com validação e upload de arquivo funcional e testável de forma independente.

---

## Phase 4: User Story 2 - Consultar produtos e visualizar arquivo (Priority: P2)

**Goal**: Listar produtos com paginação fixa de 10 registros por página (`with('categoria')`), exibir estado vazio claro, visualizar página de detalhes completa e entregar o arquivo anexado por rota autenticada.

**Independent Test**: Verificar estado vazio, criar 11 produtos e conferir 10 na página 1 e 1 na página 2, abrir `/produtos/{produto}` e `/produtos/{produto}/arquivo` autenticado e confirmar redirecionamento para `/login` sem autenticação.

### Tests for User Story 2

- [X] T014 [US2] Adicionar testes de proteção por autenticação em todas as rotas (incluindo `/produtos/{produto}/arquivo`), estado vazio, paginação de 10 registros, página de detalhes e entrega autenticada do anexo (e 404 quando ausente) em `tests/Feature/ProdutoTest.php`

### Implementation for User Story 2

- [X] T015 [US2] Implementar `index` (`Produto::with('categoria')->orderBy('descricao')->orderBy('id')->paginate(10)`), `show` (carregando `categoria`) e `arquivo` (retornando `Storage::disk('public')->response(...)` ou `404`) em `app/Http/Controllers/ProdutoController.php`
- [X] T016 [P] [US2] Criar listagem Bootstrap 5 com colunas do contrato, formatação monetária BR, indicador/miniatura de anexo, estado vazio e paginação em `resources/views/produtos/index.blade.php`
- [X] T017 [P] [US2] Criar visualização detalhada do produto com dados da categoria, pré-visualização de imagem e link para abrir/baixar o anexo em `resources/views/produtos/show.blade.php`
- [X] T018 [US2] Registrar rotas autenticadas `produtos.index` (`GET /produtos`), `produtos.show` (`GET /produtos/{produto}`) e `produtos.arquivo` (`GET /produtos/{produto}/arquivo`) em `routes/web.php`

**Checkpoint**: Consulta paginada, detalhes e visualização autenticada de anexos funcionam independentemente.

---

## Phase 5: User Story 3 - Alterar produto e gerenciar anexo (Priority: P3)

**Goal**: Permitir edição de produtos preservando o anexo atual quando nenhum arquivo novo é enviado, substituindo e removendo o anexo anterior quando novo arquivo é enviado ou removendo o anexo atual quando marcado pelo usuário.

**Independent Test**: Editar um produto com anexo nos três cenários (manter, substituir, remover) e testar envio inválido garantindo preservação dos dados e do arquivo originais.

### Tests for User Story 3

- [X] T019 [US3] Adicionar testes de edição mantendo anexo, substituindo anexo (com remoção do antigo do storage), removendo anexo via `remover_arquivo` e rejeição de edição inválida sem alterar registro ou anexo em `tests/Feature/ProdutoTest.php`

### Implementation for User Story 3

- [X] T020 [US3] Implementar `edit` e `update` em transação com gerenciamento seguro do ciclo de vida do arquivo (manter, substituir com remoção do antigo após commit e rollback do novo em erro, ou remover quando `remover_arquivo` estiver marcado) em `app/Http/Controllers/ProdutoController.php`
- [X] T021 [US3] Adaptar `resources/views/produtos/_form.blade.php` e `resources/views/produtos/form.blade.php` para modo edição (`@method('PUT')`), exibição do anexo atual e checkbox `remover_arquivo`
- [X] T022 [US3] Registrar rotas autenticadas `produtos.edit` (`GET /produtos/{produto}/editar`) e `produtos.update` (`PUT /produtos/{produto}`) em `routes/web.php`

**Checkpoint**: Cadastro, consulta e edição com gestão completa de anexos funcionam com consistência.

---

## Phase 6: User Story 4 - Excluir produto e validar integração com Categoria (Priority: P4)

**Goal**: Excluir produtos com confirmação explícita removendo o anexo físico associado sem afetar a categoria, e validar fim a fim a integração real com a Spec 001 (recálculo de margem e bloqueio de exclusão de categoria com produtos).

**Independent Test**: Excluir produto com anexo verificando remoção no banco e no `Storage` com categoria preservada; alterar margem de categoria com produtos reais e tentar excluir categoria com produto vinculado.

### Tests for User Story 4

- [X] T023 [US4] Adicionar testes de exclusão de produto (com remoção do arquivo do storage e preservação da categoria) e testes de integração real com Spec 001 (alteração de margem de categoria recalculando `valor_venda` dos produtos e bloqueio de exclusão de categoria com produto) em `tests/Feature/ProdutoTest.php`

### Implementation for User Story 4

- [X] T024 [US4] Implementar `destroy` em transação com exclusão do arquivo físico no disco `public` (quando existir) e redirecionamento com mensagem de sucesso em `app/Http/Controllers/ProdutoController.php`
- [X] T025 [US4] Confirmar formulário `DELETE` com confirmação explícita na listagem (`resources/views/produtos/index.blade.php`) e página de detalhes (`resources/views/produtos/show.blade.php`)
- [X] T026 [US4] Registrar rota autenticada `produtos.destroy` (`DELETE /produtos/{produto}`) em `routes/web.php`

**Checkpoint**: Todas as quatro user stories e a integração com Spec 001 estão implementadas e cobertas por testes.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Revisão de qualidade, aderência à Constitution, verificação de convergência e validação de `quickstart.md`.

- [X] T027 Revisar todos os arquivos PHP e Blade da Spec 002 quanto a aderência a PSR-12/Laravel, ausência de `FLOAT` para valores monetários, CSRF/XSS escaping e proteção `auth`
- [X] T028 Executar verificação de testes e cenários de `specs/002-produtos/quickstart.md` em ambiente com PHP 8.3+ e `vendor/` instalados (`composer install`, `php artisan migrate`, `php artisan test`)
- [X] T029 Executar análise de convergência (`$speckit-converge`) comparando implementação final contra `spec.md`, `plan.md`, `tasks.md` e `constitution.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende da Phase 1; bloqueia todas as user stories.
- **US1 (Phase 3)**: depende da Phase 2 e entrega o MVP.
- **US2 (Phase 4)**: depende da Phase 2 (e usa registros criados pela US1 nos testes integrados).
- **US3 (Phase 5)**: depende de `ProdutoRequest`, `ProdutoController` e `_form.blade.php` da US1.
- **US4 (Phase 6)**: depende da listagem da US2 e do `ProdutoController`.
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
- T004 e T005 podem executar em paralelo após T003.
- T007 e T011 podem executar em paralelo a T009/T010.
- T016 e T017 podem executar em paralelo após T015.

## Parallel Example: User Story 2

```text
Task: "Criar listagem em resources/views/produtos/index.blade.php"
Task: "Criar visualização detalhada em resources/views/produtos/show.blade.php"
```

## Implementation Strategy

### MVP First

1. Completar Setup (Phase 1) e Foundational (Phase 2).
2. Implementar US1 (validação estrita + cadastro + upload de arquivo + testes).
3. Validar cadastro e rejeições independentemente.
4. Avançar incrementalmente para US2 (consulta/paginação/anexo), US3 (edição/gestão de anexo) e US4 (exclusão + integração Spec 001).
5. Concluir com revisão final, testes e convergência.

## Notes

- `[P]` indica arquivos diferentes sem dependência pendente.
- Não editar artefatos de especificação em `specs/001-categorias/` nem implementar regras das Specs 005, 006, 008, 010, 011 ou 012 nesta branch.
- Não versionar `.specify/feature.json` nem `.env`.

## Validation Results

- **Migrations SQLite**: 8/8 concluídas com sucesso, incluindo `2026_11_30_000002_create_produto_table`.
- **Testes focados (`ProdutoTest`)**: 15/15 testes aprovados, 136 assertions (Unit + Feature).
- **Testes de integração (`CategoriaTest`)**: 9/9 testes aprovados, 55 assertions sobre a tabela real `produto`.
- **Suíte completa (`php artisan test`)**: 61/61 testes aprovados, 367 assertions, zero regressões.
- **Quickstart (`specs/002-produtos/quickstart.md`)**: todos os 7 cenários cobertos e aprovados pelos testes automatizados.
- **Convergência (`$speckit-converge`)**: ✅ Converged — 13/13 requisitos funcionais (`FR-001` a `FR-013`), 6/6 critérios de sucesso (`SC-001` a `SC-006`) e todos os princípios da Constitution atendidos sem lacunas.
