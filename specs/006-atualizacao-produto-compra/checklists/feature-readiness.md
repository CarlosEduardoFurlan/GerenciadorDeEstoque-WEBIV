# Feature Readiness Checklist: Atualização do Produto após Compra

**Purpose**: Revisão de qualidade dos requisitos, consistência entre módulos e prontidão arquitetural antes da implementação da Spec 006.
**Created**: 2026-12-05
**Feature**: [spec.md](../spec.md)

> **Ownership note**: `[x]` indica critérios de qualidade de requisitos verificados e satisfeitos antes da implementação.

## Completude e Clareza dos Requisitos

- [x] CHK001 A substituição direta de `valor_compra` pelo `valor_unitario` da compra (explicitamente sem média aritmética) está documentada sem ambiguidade? [Completeness, Spec §FR-001]
- [x] CHK002 A reutilização da fórmula oficial de margem da categoria da Spec 001 (`valor_compra × (1 + margem_lucro / 100)`, centavos inteiros, arredondamento meio para cima) está especificada de forma consistente? [Consistency, Spec §FR-002]
- [x] CHK003 As decisões clarificadas sobre recálculo obrigatório de `valor_venda` em toda compra (Q1:A) e precedência por ordem de registro em compras retroativas (Q2:A) estão incorporadas nos requisitos e cenários? [Clarity, Spec §FR-003, §FR-004]
- [x] CHK004 Os limites de escopo excluindo novas telas, novas migrations, Spec 007 (baixa), Spec 008 (regras de estoque) e vendas (Specs 010–012) estão claramente delimitados? [Completeness, Spec §FR-010]

## Integridade, Transações e Cobertura de Borda

- [x] CHK005 O vínculo com o item efetivamente persistido, a prevenção de duplicidade e o isolamento de produtos fora da compra estão especificados? [Coverage, Spec §FR-006]
- [x] CHK006 A atomicidade transacional (reversão completa de compra, itens, produtos e contas a pagar em caso de falha) e a rejeição de compras inválidas estão definidas? [Edge Cases, Spec §FR-005, §FR-007]
- [x] CHK007 Casos de borda monetários (margem `0,00%`, arredondamento meio centavo, validação de valor unitário positivo com até 2 casas decimais) estão cobertos? [Measurability, Spec §FR-009, §SC-004]
- [x] CHK008 A compatibilidade com os módulos dependentes (`001-categorias`, `002-produtos` e `005-compras`) está verificada sem conflitos de contrato? [Consistency, Spec §FR-008, §SC-005]
