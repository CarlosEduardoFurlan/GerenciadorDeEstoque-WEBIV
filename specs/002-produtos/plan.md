# Implementation Plan: Produtos

**Branch**: `feature/002-produtos` | **Date**: 2026-11-30 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/002-produtos/spec.md`

## Summary

Implementar o gerenciamento autenticado de produtos (CRUD completo) com relacionamento obrigatório `BelongsTo` para `Categoria` (Spec 001), campos monetários precisos (`valor_compra` e `valor_venda` positivos em decimal), controle de `quantidade_estoque` inteiro não negativo, paginação fixa de 10 registros por página, validação estrita via `FormRequest` e suporte completo a upload de arquivo associado ao produto armazenado no `Storage` do Laravel (disco `public`), com entrega autenticada e ciclo de vida seguro (manter, substituir, remover e limpar em exclusão ou rollback).

## Technical Context

**Language/Version**: PHP 8.3+

**Primary Dependencies**: Laravel 13, Eloquent ORM, Blade, Bootstrap 5, Vite e Laravel Breeze (já instalado pela Spec 009)

**Storage**: SQLite via migrations do Laravel; arquivos enviados armazenados no disco `public` do Laravel Storage (`storage/app/public/produtos`)

**Testing**: Laravel Test Runner com PHPUnit 12.5+ (`RefreshDatabase` em SQLite `:memory:` e `Storage::fake('public')`)

**Target Platform**: Aplicação web executada em servidor PHP compatível com Laravel 13

**Project Type**: Aplicação web Laravel monolítica MVC

**Performance Goals**: Exibir no máximo 10 produtos por página com carregamento eager (`with('categoria')`) evitando consultas N+1

**Constraints**: MVC convencional; `FormRequest` para validação estrita; sem `FLOAT` para valores monetários; sem Laravel Boost, APIs desnecessárias ou Repository Pattern; compatibilidade estrita com o contrato de tabela/colunas já consumido pela Spec 001 (`AtualizarMargemCategoria` e `CategoriaController`)

**Scale/Scope**: CRUD acadêmico de 1 entidade principal (`Produto`) integrada à entidade existente (`Categoria`), 4 views Blade (incluindo parcial de formulário), 1 rota autenticada para entrega de arquivo, 1 teste de Feature completo (`ProdutoTest`), 1 teste unitário (`ProdutoTest` unit) e ajuste de integração em `CategoriaTest`

## Constitution Check

*GATE: aprovado antes da pesquisa e revalidado após o design.*

| Princípio | Verificação | Resultado |
|---|---|---|
| I. Requisitos do professor | Atende todos os campos vigentes (`descricao`, `valor_compra`, `valor_venda`, `categoria`, `quantidade_estoque`) e o requisito transversal de upload de arquivo alocado à Spec 002 | PASS |
| II. Spec-Driven Development | Fluxo `specify → clarify → plan → checklist → tasks → analyze → implement → converge` seguido em `specs/002-produtos/` | PASS |
| III. Stack obrigatória e autenticação | PHP 8.3+, Laravel 13, SQLite, Blade, Bootstrap 5, Vite; reutiliza middleware `auth` do Laravel Breeze | PASS |
| IV. Banco de dados e persistência | Migration `produto` com PK, FK `categoria_id` com `restrictOnDelete()`, índices e `decimal(12,2)` (sem `FLOAT`) | PASS |
| V. Regras de negócio no backend | `ProdutoRequest` valida todos os campos e arquivo no backend; operações de persistência + arquivo protegem contra arquivos órfãos | PASS |
| VI. Simplicidade | MVC e Eloquent diretos; reaproveita `AtualizarMargemCategoria::calcularPreco` sem abstrações especulativas | PASS |
| VII. Validação, paginação e testabilidade | Formulários validados, `paginate(10)`, testes Feature/Unit PHPUnit e `quickstart.md` | PASS |
| VIII. Nomenclatura e domínio | Tabela `produto`, model `Produto`, rotas e mensagens em português e `snake_case` | PASS |
| IX. Governança dos requisitos | Não altera Specs de outros integrantes; registra decisões na Spec 002 | PASS |

**Revalidação pós-design**: PASS. Nenhuma violação constitucional nem complexidade injustificada.

## Project Structure

### Documentation (this feature)

```text
specs/002-produtos/
├── checklists/
│   ├── feature-readiness.md
│   └── requirements.md
├── contracts/
│   └── routes-and-ui.md
├── data-model.md
├── plan.md
├── quickstart.md
├── research.md
├── spec.md
└── tasks.md
```

### Source Code (repository root)

```text
app/
├── Http/
│   ├── Controllers/ProdutoController.php
│   └── Requests/ProdutoRequest.php
└── Models/
    ├── Categoria.php          (adição do relacionamento inverso hasMany produtos)
    └── Produto.php

database/migrations/
└── 2026_11_30_000002_create_produto_table.php

resources/views/
├── template.blade.php         (adição do link Produtos no menu autenticado)
└── produtos/
    ├── _form.blade.php
    ├── form.blade.php
    ├── index.blade.php
    └── show.blade.php

routes/web.php                 (registro das rotas autenticadas de produtos)

tests/
├── Feature/
│   ├── CategoriaTest.php      (adequação à tabela real `produto` criada pela Spec 002)
│   └── ProdutoTest.php
└── Unit/
    └── ProdutoTest.php
```

**Structure Decision**: Seguir rigorosamente o padrão MVC estabelecido pelas Specs `001-categorias` e `004-formas-pagamento`, mantendo `ProdutoController`, `ProdutoRequest`, `Produto` e views Blade em `resources/views/produtos/`. O cálculo de preço baseado na margem reutiliza diretamente `AtualizarMargemCategoria::calcularPreco()` sem duplicar aritmética decimal.

## Complexity Tracking

Não há violações constitucionais nem complexidade adicional a justificar.
