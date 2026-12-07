# Tasks: Entrada no Estoque após Compra

**Input**: Design documents from `specs/008-entrada-estoque/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md

**Tests**: PHPUnit for service behavior, purchase integration, and transaction rollback.

## Phase 1: Setup e Verificação de Dependências

**Purpose**: Confirmar contratos existentes antes de implementar.

- [x] T001 Comparar campos e tipo/precisão de estoque e quantidades com Specs 002/005 e Models integrados
- [x] T002 Revisar Models, relações e fluxo de criação da Spec 005 e registrar integração em `contracts/purchase-integration.md`
- [x] T003 Revisar serviço da Spec 006 e geração financeira da Spec 007 dentro do fluxo de compra
- [x] T004 Resolver conflito de linhas repetidas com o usuário e preservar a restrição da Spec 005

## Phase 2: Base Compartilhada

**Purpose**: Registrar os tipos e a propriedade transacional confirmados.

- [x] T005 Atualizar `data-model.md` com Models, relações e tipos finais
- [x] T006 Definir no contrato o serviço, o ponto da chamada e o limite transacional externo

## Phase 3: User Story 1 — Registrar entrada dos itens comprados (Priority: P1) — MVP

**Goal**: Acrescentar ao estoque a quantidade inteira de cada item da nova compra dentro da transação principal.

### Tests for User Story 1

- [x] T007 [US1] Criar testes unitários para incremento, quantidade/produto inválido e overflow do limite inteiro em `tests/Unit/RegistrarEntradaEstoqueTest.php`
- [x] T008 [US1] Criar teste integrado de compra nova com um produto e estoque final esperado em `tests/Feature/EntradaEstoqueCompraTest.php`
- [x] T009 [US1] Criar teste de falha em efeito coordenado verificando rollback de compra e estoque em `tests/Feature/EntradaEstoqueCompraTest.php`

### Implementation for User Story 1

- [x] T010 [US1] Implementar `RegistrarEntradaEstoque::registrar()` para incrementar o produto associado a cada ItemCompra persistido
- [x] T011 [US1] Garantir validação de quantidade positiva e referência ao produto carregado/bloqueado; não alterar custo
- [x] T012 [US1] Substituir o incremento inline em `RegistrarCompraService` por uma chamada ao serviço 008 após persistir itens e atualizar custo

## Phase 4: User Story 2 — Preservar estoque não comprado (Priority: P2)

**Goal**: Atualizar todos e somente os produtos presentes nos itens aceitos pela compra.

### Tests for User Story 2

- [x] T013 [US2] Adicionar teste integrado com múltiplos produtos e produto ausente da compra mantendo estoque
- [x] T014 [US2] Confirmar no limite HTTP que produto repetido continua rejeitado e não altera estoque

### Implementation for User Story 2

- [x] T015 [US2] Garantir que o serviço só incrementa produtos referenciados pelos itens recebidos

## Phase 5: Polish e Validação Cruzada

- [x] T016 [P] Atualizar quickstart conforme fluxo e tipos integrados
- [x] T017 Executar testes focados e suíte completa com `php artisan test`
- [x] T018 Executar cenários do quickstart e registrar resultado nesta task list
- [x] T019 Revisar `git diff` para assegurar que alterações se limitam à Spec 008 e ao ponto de integração autorizado em `RegistrarCompraService`

## Evidências de Validação

- `php artisan test`: 97 testes passaram, com 631 asserções.
- Cenários do quickstart cobertos pelos testes de integração e unitários, incluindo rollback após incremento parcial e rejeição de overflow.
- Pint passou nos arquivos PHP desta feature e no call site alterado; a checagem global sinaliza apenas `tests/Feature/CategoriaTest.php`, existente fora do escopo da Spec 008.
- `git diff --check` sem erros; alterações revisadas limitam-se à documentação/código/testes da Spec 008 e à integração em `RegistrarCompraService`.

## Dependencies & Execution Order

```text
002 + 005 + 006 + 007 (integradas)
                 ↓
       confirmar contrato (feito)
                 ↓
       US1: serviço e integração
                 ↓
       US2: vários produtos e isolamento
                 ↓
       testes / quickstart / review
```

- T001–T006 concluídas após integração e confirmação do usuário.
- T007–T009 definem comportamento e atomicidade antes da implementação.
- T010–T012 usam as dependências sem alterar schema, validação de compra ou fluxo financeiro.
- T013–T015 cobrem múltiplos produtos e a restrição de produto distinto já pertencente à Spec 005.

## Implementation Strategy

1. Criar testes para serviço, integração de compra e rollback.
2. Extrair a atualização inline de estoque para o serviço da Spec 008 e integrar dentro da transação existente.
3. Cobrir múltiplos produtos, produto não comprado e rejeição de duplicidade.
4. Rodar suíte, quickstart, revisão e convergência.
