# Implementation Plan: Entrada no Estoque após Compra

**Branch**: `feature/008-entrada-estoque` | **Date**: 2026-11-30 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/008-entrada-estoque/spec.md`

## Summary

Acrescentar ao estoque as quantidades dos produtos quando a Spec 005 confirmar uma nova compra. Um serviço da Spec 008 aplica a entrada dentro da transação existente de `RegistrarCompraService::executar()`. A Spec 005 permite somente uma linha por produto em cada compra, regra mantida por decisão do usuário. As dependências 002/005/006/007 estão integradas; quantidades são inteiras.

## Technical Context

**Language/Version**: PHP 8.3+

**Primary Dependencies**: Laravel 13, Eloquent ORM, `Produto`, `Compra`, `ItemCompra`, `RegistrarCompraService` e `AtualizarProdutoAposCompraService`

**Storage**: SQLite por migrations existentes das Specs donas dos dados; a Spec 008 não prevê tabela ou migration própria

**Testing**: Testes de unidade/feature com PHPUnit e testes de integração no fluxo real de compra

**Target Platform**: Aplicação web Laravel 13

**Project Type**: Aplicação Laravel monolítica MVC

**Performance Goals**: Uma entrada por compra processa todos os itens sem atualizar produtos fora da compra; sem meta adicional de desempenho definida

**Constraints**: Não criar CRUD de compra ou produto; não implementar atualização de custo (006), contas a pagar (007), venda ou saída; preservar linhas distintas e unicidade de produto da Spec 005; compra e efeitos compartilham a transação externa já definida

**Scale/Scope**: Um serviço reutilizável de entrada e sua chamada no fluxo de criação de compra; sem telas próprias ou histórico de movimentação

## Constitution Check

*GATE: revisão inicial e revisão pós-design.*

| Princípio | Verificação | Resultado |
|---|---|---|
| Requisitos do professor | Implementa somente o acréscimo de quantidade após compra | PASS |
| Spec-driven development | Specify, clarify, plan, checklist e tasks atualizados após integrar dependências | PASS |
| Stack obrigatória | PHP 8.3+, Laravel 13, SQLite, Blade, Bootstrap, MVC e Eloquent | PASS |
| Persistência | Nenhuma estrutura de banco é criada pela Spec 008; utiliza Produto existente | PASS |
| Atomicidade | Serviço de estoque não abre transação; propaga falhas à transação de `RegistrarCompraService` | PASS |
| Simplicidade | Serviço de domínio único, sem tabela de movimentação ou arquitetura adicional | PASS |
| Validação/testabilidade | Testes PHPUnit para item único, múltiplos, rejeição de duplicidade no limite da compra e falha atômica | PASS |
| Domínio | `Produto`, `Compra`, `ItemCompra` em português conforme modelos finais | PASS |
| Responsabilidade | Custos 006, financeiro 007, cadastro 002 e compra 005 permanecem com seus responsáveis | PASS |

**Revalidação pós-design**: PASS. Specs dependentes e ponto transacional foram revisados; contrato detalhado em [purchase-integration.md](contracts/purchase-integration.md).

## Project Structure

### Documentation (this feature)

```text
specs/008-entrada-estoque/
├── checklists/
│   ├── requirements.md
│   └── feature-readiness.md
├── contracts/
│   └── purchase-integration.md
├── data-model.md
├── plan.md
├── quickstart.md
├── research.md
├── spec.md
└── tasks.md
```

### Source Code (repository root)

```text
app/Services/RegistrarEntradaEstoque.php
app/Services/RegistrarCompraService.php (ponto de integração existente)
tests/Unit/RegistrarEntradaEstoqueTest.php
tests/Feature/EntradaEstoqueCompraTest.php
```

The only upstream-owned file touched is `app/Services/RegistrarCompraService.php`, limited to injecting and calling the Spec 008 service inside its existing transaction.

**Structure Decision**: A single Laravel service owns the stock increment, called once by the purchase registration flow. No new model, controller, migration, route, or view is expected in Spec 008.

## Complexity Tracking

No constitutional exception is requested. Cross-Spec integration remains a gating dependency rather than a reason to add abstractions.

