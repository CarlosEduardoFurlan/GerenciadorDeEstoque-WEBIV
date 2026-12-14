# Implementation Plan: Spec 012 — Contas a Receber

**Branch**: `feature/012-contas-receber` | **Date**: 2026-12-13 | **Spec**: [spec.md](spec.md)

## Summary

Consultar e dar baixa em contas a receber geradas pela Spec 011 e exibir relatório por período da data da venda. Specs 004, 008, 010 e 011 estão integradas na branch. A Spec 012 reutiliza `ContaReceber` sem migration.

## Technical Context

- PHP 8.3+, Laravel 13, SQLite, Eloquent, Breeze, Blade, Bootstrap 5 e Vite.
- Reutilizar o schema de contas criado pela Spec 011; não criar migration antecipada.
- PHPUnit para baixa, classificação, intervalo inclusivo, autenticação, paginação e integração após 011.

## Constitution Check

| Princípio | Verificação | Resultado |
|---|---|---|
| Requisitos oficiais | Baixa e relatório pela data da venda, três totais | PASS |
| Spec-driven | Spec, plano, checklist e tasks atualizados após revisar a Spec 011 | PASS |
| Stack | Laravel, SQLite, Breeze, Blade, Bootstrap | PASS |
| Persistência | Reutilizar schema da venda/ContaReceber; não criar migration | PASS |
| Atomicidade | Geração permanece na transação 011; baixa usa update condicional | PASS |
| Validação e paginação | Validar datas; listar em 10 | PASS |
| Precisão | Valores decimal(12,2); totais acumulados em centavos sem FLOAT | PASS |

## Scope

Arquivos da feature: controller e Form Requests de ContaReceber, serviço de relatório, views `resources/views/contas_receber/`, rotas, navegação e testes. O model existente será ampliado sem migration. Não criar venda, cliente, geração de parcelas, e-mail ou saída de estoque.

## Relatório Proposto

Filtrar data da venda em intervalo inclusivo. Separar pagas pela data de pagamento, não pagas com vencimento anterior a hoje e não pagas com vencimento hoje ou futuro. Calcular totais do período completo e paginar detalhes, preservando centavos e filtros.

## Integration

O contrato de leitura está confirmado em `ContaReceber`, `Venda` e `RegistrarVendaService`. Baixa é idempotente via update condicional em `data_pagamento`. O relatório filtra `venda.data` no período inclusivo e totaliza parcelas completas por centavos.
