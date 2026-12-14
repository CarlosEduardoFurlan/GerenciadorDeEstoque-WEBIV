# Tasks: Atualização do Produto após Compra

**Input**: Design documents from `specs/006-atualizacao-produto-compra/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/service-and-integration.md`, `quickstart.md`

**Tests**: Testes automatizados Laravel/PHPUnit (Unit e Feature) são obrigatórios pela Spec, pelo Plan e pela solicitação do usuário.

**Organization**: Tasks são organizadas por fase e por user story para permitir implementação incremental, rastreabilidade completa aos requisitos (`FR-001`–`FR-010`) e testes independentes.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Pode executar em paralelo quando atua em arquivo diferente sem dependência incompleta.
- **[Story]**: Mapeia a tarefa à user story correspondente (`[US1]`, `[US2]`, `[US3]`).
- Todos os itens informam o caminho exato do arquivo e a rastreabilidade aos requisitos.

## Phase 1: Setup (Análise e Preparação)

**Purpose**: Confirmar contratos existentes das Specs 001, 002 e 005 sem criar migrations nem duplicar regras.

- [X] T001 Validar contratos de cálculo (`AtualizarMargemCategoria::calcularPreco`, `Produto::calcularValorVendaPorMargem`) e fluxo transacional em `app/Services/RegistrarCompraService.php` (`FR-002`, `FR-008`)

---

## Phase 2: Foundational (Regras Financeiras Centrais)

**Purpose**: Implementar o Service dedicado de domínio da Spec 006 com validação defensiva de decimais, precisão em centavos e vínculo ao `ItemCompra` persistido.

**⚠️ CRITICAL**: Todas as user stories dependem deste Service.

- [X] T002 Criar `AtualizarProdutoAposCompraService` com `calcularValoresFinanceiros()` (validação de `valor_unitario` positivo com até 2 casas decimais e `margem_lucro` não negativa com até 2 casas decimais, delegando para `Produto::calcularValorVendaPorMargem()` sem `float`) e `atualizarPorItem(ItemCompra $itemCompra, ?Produto $produto = null)` (exigindo `$itemCompra->exists`, correspondência de `produto_id`, `categoria` vinculada, atualizando apenas `valor_compra` e `valor_venda` sem média aritmética) em `app/Services/AtualizarProdutoAposCompraService.php` (`FR-001`, `FR-002`, `FR-003`, `FR-006`, `FR-009`, `FR-010`)

**Checkpoint**: Regra financeira pura e atualização de produto por item isoladas e prontas para integração.

---

## Phase 3: User Story 1 - Atualizar custo e preço de venda do produto ao registrar uma compra (Priority: P1) 🎯 MVP

**Goal**: Integrar `AtualizarProdutoAposCompraService` no fluxo transacional de registro de compra para atualizar `valor_compra` (sem média aritmética) e recalcular sempre `valor_venda` pela margem da categoria.

**Independent Test**: Registrar compra válida com produtos de categorias com margens distintas (incluindo `0,00%`, arredondamento `0,05` + `30%` → `0,07` e produto com `valor_venda` manual anterior) e conferir `valor_compra` e `valor_venda` atualizados ao centavo sem afetar produtos fora da compra.

### Tests for User Story 1

- [X] T003 [P] [US1] Criar testes unitários de cálculo em centavos, margem zero, arredondamento meio centavo, validação de valores inválidos e pré-condições de `ItemCompra`/`Produto` em `tests/Unit/AtualizarProdutoAposCompraServiceTest.php` (`FR-001`, `FR-002`, `FR-009`, `SC-004`)
- [X] T004 [US1] Criar testes Feature de compra válida atualizando `valor_compra` (sem média) e recalculando `valor_venda` pela margem da categoria (múltiplos itens, margem `0,00%`, arredondamento meio centavo, recálculo mesmo com `valor_venda` manual e mesmo custo anterior, e isolamento de produtos fora da compra) em `tests/Feature/AtualizacaoProdutoAposCompraTest.php` (`FR-001`, `FR-002`, `FR-003`, `FR-006`, `SC-001`, `SC-002`, `SC-004`)

### Implementation for User Story 1

- [X] T005 [US1] Integrar `AtualizarProdutoAposCompraService` via injeção de dependência no construtor (com default `new AtualizarProdutoAposCompraService`), adicionar `->with('categoria')` no carregamento com `lockForUpdate()` e chamar `atualizarPorItem($itemCompra, $produto)` imediatamente após `$compra->itens()->create(...)` preservando a atualização de `quantidade_estoque` e contas a pagar em `app/Services/RegistrarCompraService.php` (`FR-001`, `FR-002`, `FR-003`, `FR-005`, `FR-006`, `FR-008`)

**Checkpoint**: Toda compra válida atualiza `valor_compra` e recalcula `valor_venda` de forma atômica e coerente com a margem da categoria.

---

## Phase 4: User Story 2 - Manter consistência em compras sucessivas do mesmo produto (Priority: P2)

**Goal**: Garantir que compras sucessivas (custo subindo, custo descendo e data retroativa) sigam sempre a ordem de registro sem média aritmética e sem atualizações duplicadas em consultas.

**Independent Test**: Registrar compras sequenciais do mesmo produto variando preço (subindo, descendo e com data retroativa) e consultar a compra depois, comprovando ausência de média aritmética e ausência de reaplicação.

### Tests for User Story 2

- [X] T006 [US2] Adicionar testes Feature para compras sucessivas (aumento de custo, redução de custo sem média aritmética, compra com data retroativa seguindo ordem de registro, consulta posterior sem duplicidade e recálculo posterior via Spec 001 ao mudar margem da categoria) em `tests/Feature/AtualizacaoProdutoAposCompraTest.php` (`FR-001`, `FR-004`, `FR-006`, `FR-008`, `SC-001`, `SC-005`)

**Checkpoint**: Comportamento em compras recorrentes e retroativas verificado e protegido contra regressão.

---

## Phase 5: User Story 3 - Garantir integridade transacional e rejeição de compras inválidas (Priority: P3)

**Goal**: Garantir que compras inválidas não alterem produtos e que qualquer falha durante a atualização financeira reverta integralmente compra, itens, produtos e contas a pagar.

**Independent Test**: Submeter compras inválidas e simular falha de banco via trigger SQLite no segundo item da compra, verificando rollback integral de todos os registros envolvidos.

### Tests for User Story 3

- [X] T007 [US3] Adicionar testes Feature para compra inválida não alterando `valor_compra`/`valor_venda` e para rollback transacional completo em falha simulada durante a atualização do produto (revertendo `compra`, `item_compra`, `conta_pagar`, `valor_compra`, `valor_venda` e `quantidade_estoque`) em `tests/Feature/AtualizacaoProdutoAposCompraTest.php` (`FR-005`, `FR-007`, `FR-009`, `SC-003`)

**Checkpoint**: Integridade transacional e proteção contra compras inválidas comprovadas por testes automatizados.

---

## Phase 6: Polish & Validação Final

**Purpose**: Executar toda a suíte de testes, formatação Pint, validação de `quickstart.md` e convergência Spec Kit.

- [X] T008 Executar formatação/verificação de estilo (`php vendor/bin/pint --test`) nos arquivos alterados da Spec 006
- [X] T009 Executar testes focados (`AtualizarProdutoAposCompraServiceTest`, `AtualizacaoProdutoAposCompraTest`, `CompraTest`, `CategoriaTest`, `ProdutoTest`) e a suíte completa (`php artisan test`) confirmando 0 falhas e 0 regressões (`SC-005`)
- [X] T010 Executar análise de convergência (`$speckit-converge`) verificando 100% de alinhamento entre `spec.md`, `plan.md`, `tasks.md`, `constitution.md` e código implementado, registrando os resultados de validação em `specs/006-atualizacao-produto-compra/tasks.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende da Phase 1; bloqueia todas as user stories.
- **US1 (Phase 3)**: depende da Phase 2 e entrega o MVP integrado.
- **US2 (Phase 4)**: depende da integração da US1.
- **US3 (Phase 5)**: depende da integração da US1.
- **Polish (Phase 6)**: depende de todas as histórias concluídas.

### Parallel Opportunities

- T003 (`tests/Unit/AtualizarProdutoAposCompraServiceTest.php`) pode ser escrita em paralelo com T004/T005 após a definição do contrato em T002.

## Notes

- Não criar novas migrations, campos ou tabelas.
- Não editar arquivos de especificação de outros integrantes (`specs/001-categorias/`, `specs/002-produtos/`, `specs/005-compras/`).
- Não implementar média aritmética sob nenhuma hipótese.
- Não versionar `.specify/feature.json` nem `.env`.

## Validation Results

- **Sintaxe PHP (`php -l`)**: 4/4 arquivos PHP validados sem erros.
- **Estilo (`php vendor/bin/pint --test`)**: aprovado (`passed`) nos 4 arquivos PHP da Spec 006.
- **Suíte completa (`php artisan test`)**: **82/82 testes aprovados**, **511 assertions** (2.933 ms), incluindo 10 testes unitários em `AtualizarProdutoAposCompraServiceTest`, 6 testes de integração em `AtualizacaoProdutoAposCompraTest` e todos os testes existentes de `Categoria`, `Produto`, `Fornecedor`, `FormaPagamento`, `Compra` e `Auth` sem regressões.
- **Quickstart (`specs/006-atualizacao-produto-compra/quickstart.md`)**: todos os 6 cenários cobertos e aprovados pelos testes automatizados.
- **Convergência (`$speckit-converge`)**: ✅ Converged — 10/10 requisitos funcionais (`FR-001` a `FR-010`), 5/5 critérios de sucesso (`SC-001` a `SC-005`), decisões de plano e princípios da Constitution integralmente satisfeitos sem lacunas.
