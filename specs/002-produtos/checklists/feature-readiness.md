# Feature Readiness Checklist: Produtos

**Purpose**: Revisão de qualidade dos requisitos e prontidão arquitetural antes da implementação da Spec 002.
**Created**: 2026-11-30
**Feature**: [spec.md](../spec.md)

> **Ownership note**: `[x]` indica critérios de qualidade de requisitos verificados e satisfeitos antes da implementação.

## Completude e Clareza dos Requisitos

- [x] CHK001 Todos os campos obrigatórios do produto (`descricao`, `valor_compra`, `valor_venda`, `categoria`, `quantidade_estoque`) e o anexo opcional estão especificados com regras de validação claras? [Completeness, Spec §FR-001, §FR-002]
- [x] CHK002 Os formatos permitidos (JPG, JPEG, PNG, WEBP, PDF) e o limite máximo de tamanho (2 MB) do upload de arquivo estão definidos sem ambiguidade? [Clarity, Spec §FR-004]
- [x] CHK003 O comportamento de preenchimento de `valor_venda` e sua integração com o recálculo pela margem da categoria (Spec 001) estão documentados sem conflitos? [Consistency, Spec §FR-003, §FR-010]
- [x] CHK004 Os limites de escopo excluindo Specs futuras (005, 006, 008, 010–012) estão explicitamente delimitados? [Completeness, Spec §FR-013]

## Cobertura de Cenários e Casos de Borda

- [x] CHK005 Todos os fluxos de ciclo de vida do anexo (cadastro sem arquivo, cadastro com arquivo, manter na edição, substituir na edição, remover na edição e excluir produto) estão cobertos? [Coverage, Spec §US1, §US3, §US4]
- [x] CHK006 Os cenários de erro de validação, valores monetários não positivos, estoque negativo/decimal, categoria inexistente e rollback de arquivos órfãos estão especificados? [Edge Cases, Spec §FR-005]
- [x] CHK007 A paginação fixa de 10 registros por página e o estado vazio da listagem estão mensuráveis nos critérios de aceitação? [Measurability, Spec §FR-006, §SC-003]
- [x] CHK008 A proteção por autenticação cobre todas as rotas do CRUD e também o acesso ao arquivo anexado? [Security, Spec §FR-012, §SC-005]
