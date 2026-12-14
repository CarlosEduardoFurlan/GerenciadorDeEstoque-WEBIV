# Implementation Plan: Clientes

**Branch**: `feature/010-clientes` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/010-clientes/spec.md`

## Summary

Implementar o gerenciamento autenticado de clientes (CRUD completo: listagem paginada de 10 em 10, cadastro, visualização de detalhes, edição e exclusão com confirmação e proteção defensiva contra vínculos futuros em `venda` e `conta_receber`), utilizando Laravel MVC convencional, Form Request (`ClienteRequest`), rotas RESTful nomeadas sob middleware `auth`, views Blade com Bootstrap 5 integradas ao `template.blade.php` e testes automatizados PHPUnit (Feature e Unit). A feature prepara o contrato da tabela `cliente` para as futuras Specs 011 e 012 sem antecipar suas migrations, models ou regras.

## Technical Context

**Language/Version**: PHP 8.3+ (ambiente local: PHP 8.4.28)

**Primary Dependencies**: Laravel 13, Eloquent ORM, Blade, Bootstrap 5, Vite e Laravel Breeze (já integrado pela Spec 009)

**Storage**: SQLite via migration do Laravel (`cliente`)

**Testing**: Laravel Test Runner com PHPUnit 12.5+ (`RefreshDatabase` em SQLite `:memory:`)

**Target Platform**: Aplicação web Laravel monolítica MVC

**Project Type**: Cadastro CRUD autenticado em aplicação web Blade + Bootstrap 5

**Performance Goals**: Exibir no máximo 10 clientes por página ordenados por `nome` (com índice na coluna `nome`) e desempate determinístico por `id`

**Constraints**: MVC convencional sem Service desnecessário ou Repository Pattern (Constitution VI); Form Request para validação no backend; sem índices `unique` em `documento` ou `email`; sem validação algorítmica de CPF/CNPJ; sem antecipar tabelas/models/rotas das Specs 011 e 012; sem alterar arquivos de outras Specs

**Scale/Scope**: 1 migration (`cliente`), 1 Model (`Cliente`), 1 Form Request (`ClienteRequest`), 1 Controller (`ClienteController`), 7 rotas autenticadas, 4 views Blade (`index`, `form`, `_form`, `show`), 1 item no menu (`template.blade.php`), 1 suíte de testes Feature e 1 suíte de testes Unit

## Constitution Check

*GATE: aprovado antes da pesquisa e revalidado após o design.*

| Princípio | Verificação | Resultado |
|---|---|---|
| I. Requisitos do professor | Contempla todos os campos definidos em `DE VENDA` (`id`, `nome`, `documento`, `email`, `endereco`, `telefone`) e prepara integração para 011/012 | PASS |
| II. Spec-Driven Development | Fluxo completo `specify → clarify → plan → checklist → tasks → analyze → implement → converge` seguido em `specs/010-clientes/` | PASS |
| III. Stack obrigatória e autenticação | PHP 8.3+, Laravel 13, SQLite, Blade, Bootstrap 5, Vite; reutiliza middleware `auth` do Laravel Breeze | PASS |
| IV. Banco de dados e persistência | Migration `cliente` com PK, limites explícitos e índice em `nome`; sem `unique` indevido | PASS |
| V. Regras de negócio no backend | `ClienteRequest` valida todos os campos no backend; `ClienteController::destroy()` executa verificação defensiva e exclusão em `DB::transaction()` | PASS |
| VI. Simplicidade | CRUD MVC direto seguindo exatamente o padrão de `001-categorias`, `002-produtos` e `004-formas-pagamento` | PASS |
| VII. Validação, paginação e testabilidade | Formulários validados, `paginate(10)` com resumo em português, testes Feature/Unit PHPUnit e `quickstart.md` | PASS |
| VIII. Nomenclatura e domínio | Tabela `cliente`, model `Cliente`, rotas `/clientes`, views e mensagens em português e `snake_case` | PASS |
| IX. Governança dos requisitos | Não altera artefatos de outras Specs nem antecipa código das Specs 011 e 012 | PASS |

**Revalidação pós-design**: PASS. Nenhuma violação constitucional nem complexidade injustificada.

## Project Structure

### Documentation (this feature)

```text
specs/010-clientes/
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
│   ├── Controllers/ClienteController.php
│   └── Requests/ClienteRequest.php
└── Models/
    └── Cliente.php

database/migrations/
└── 2026_12_12_000010_create_cliente_table.php

resources/views/
├── template.blade.php          (adição do link Clientes no menu autenticado)
└── clientes/
    ├── _form.blade.php
    ├── form.blade.php
    ├── index.blade.php
    └── show.blade.php

routes/web.php                  (registro das 7 rotas RESTful autenticadas de clientes)

tests/
├── Feature/
│   └── ClienteTest.php
└── Unit/
    └── ClienteTest.php
```

**Structure Decision**: Seguir integralmente a estrutura RESTful moderna estabelecida em `001-categorias`, `002-produtos` e `004-formas-pagamento` (rotas nomeadas `clientes.*`, exclusão por `DELETE` com CSRF, views agrupadas em `resources/views/clientes/` com parcial `_form.blade.php` e paginação em português reutilizando `resources/views/pagination/produtos.blade.php` com `ariaLabel` customizado). Não criar Service layer por se tratar de CRUD simples sem cálculo complexo (Constitution VI).

## Complexity Tracking

Não há violações constitucionais nem complexidade adicional a justificar.
