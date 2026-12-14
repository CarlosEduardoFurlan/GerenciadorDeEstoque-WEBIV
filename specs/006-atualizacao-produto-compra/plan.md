# Implementation Plan: Atualização do Produto após Compra

**Branch**: `feature/006-atualizacao-produto-compra` | **Date**: 2026-12-05 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/006-atualizacao-produto-compra/spec.md`

## Summary

Encapsular e integrar a regra de atualização financeira do produto após compra (`valor_compra` e `valor_venda`) em um Service dedicado (`AtualizarProdutoAposCompraService`), reutilizando integralmente o cálculo em centavos inteiros da Spec 001 (`Produto::calcularValorVendaPorMargem` → `AtualizarMargemCategoria::calcularPreco`) e integrando-o de forma atômica dentro da transação única de `RegistrarCompraService` (Spec 005). Ao salvar cada `ItemCompra`, o `valor_compra` do produto é substituído diretamente pelo `valor_unitario` registrado (sem média aritmética) e o `valor_venda` é sempre recalculado conforme a margem da categoria vinculada, respeitando a ordem de registro das compras e preservando estoque, contas a pagar e todos os módulos existentes.

## Technical Context

**Language/Version**: PHP 8.3+ (ambiente local: PHP 8.4.28)

**Primary Dependencies**: Laravel 13, Eloquent ORM, SQLite, Blade, Bootstrap 5, Vite e Laravel Breeze

**Storage**: SQLite via migrations existentes (`categoria`, `produto`, `compra`, `item_compra`, `conta_pagar`) — **nenhuma nova migration necessária**

**Testing**: Laravel Test Runner com PHPUnit 12.5+ (`RefreshDatabase` em SQLite `:memory:`)

**Target Platform**: Aplicação web Laravel monolítica MVC

**Project Type**: Regra de negócio e integração transacional no backend (sem novas rotas nem telas)

**Performance Goals**: Carregar `Produto::with('categoria')` em uma única consulta com `lockForUpdate()` no `RegistrarCompraService`, eliminando consultas N+1 durante a atualização dos itens

**Constraints**: Sem `FLOAT` para dinheiro; sem média aritmética; sem novas tabelas/colunas; sem alterar regras não relacionadas da Spec 005; sem modificar Specs de outros integrantes; preservação integral de transações e rollback atômico

**Scale/Scope**: 1 Service de domínio (`AtualizarProdutoAposCompraService`), 1 integração cirúrgica em `RegistrarCompraService`, 1 suíte de testes Unit e 1 suíte de testes Feature dedicadas à Spec 006

## Constitution Check

*GATE: aprovado antes da pesquisa e revalidado após o design.*

| Princípio | Verificação | Resultado |
|---|---|---|
| I. Requisitos do professor | Atualiza `valor_compra` pelo valor da compra e mantém `valor_venda` coerente com a margem da categoria, sem média aritmética | PASS |
| II. Spec-Driven Development | Fluxo `specify → clarify → plan → checklist → tasks → analyze → implement → converge` seguido em `specs/006-atualizacao-produto-compra/` | PASS |
| III. Stack obrigatória e autenticação | PHP 8.3+, Laravel 13, SQLite, Eloquent e Services; rotas existentes de compra permanecem sob middleware `auth` | PASS |
| IV. Banco de dados e persistência | Reutiliza schema existente (`decimal(12,2)` e `decimal(7,2)`); zero `FLOAT` para dinheiro; sem migrations desnecessárias | PASS |
| V. Regras de negócio no backend | Regra crítica centralizada em Service backend, validando valor unitário e executada atomicamente na `DB::transaction()` da compra | PASS |
| VI. Simplicidade | Um único Service coeso (`AtualizarProdutoAposCompraService`), sem eventos/listeners indiretos, Repository Pattern ou abstrações especulativas | PASS |
| VII. Validação, paginação e testabilidade | Mantém validações de `CompraRequest` e adiciona validação defensiva no Service; testes Unit e Feature PHPUnit + `quickstart.md` | PASS |
| VIII. Nomenclatura e domínio | Nomes em português (`AtualizarProdutoAposCompraService`, `valor_compra`, `valor_venda`, `margem_lucro`) | PASS |
| IX. Governança dos requisitos | Não modifica arquivos em `specs/001-categorias/`, `specs/002-produtos/` ou `specs/005-compras/` | PASS |

**Revalidação pós-design**: PASS. Nenhuma violação constitucional nem complexidade injustificada.

## Análise de Consistência entre Módulos (001, 002 e 005)

1. **Compatibilidade com Spec 001 (`Categoria` e `AtualizarMargemCategoria`)**:
   - `AtualizarMargemCategoria::calcularPreco(string $valorCompra, string $margem): string` já implementa `intdiv($custo * (10000 + $percentual) + 5000, 10000)` sem ponto flutuante.
   - `Produto::calcularValorVendaPorMargem()` delega para `AtualizarMargemCategoria::calcularPreco()`, garantindo fonte única da fórmula.
   - Alterar a margem da categoria posteriormente continuará lendo o novo `produto.valor_compra` e recalculando `produto.valor_venda` com exatamente a mesma fórmula.
2. **Compatibilidade com Spec 002 (`Produto`)**:
   - `produto.categoria_id` é FK obrigatória (`restrictOnDelete()`), garantindo que todo produto persistido possua uma categoria válida.
   - O CRUD de produtos continua permitindo edição manual de `valor_venda`, enquanto o registro de qualquer compra recalcula `valor_venda` pela margem da categoria (clarificação Q1:A).
3. **Compatibilidade com Spec 005 (`RegistrarCompraService` e `CompraTest`)**:
   - `RegistrarCompraService` já impede repetição de produto na mesma compra (`array_unique`) e valida em `CompraRequest` (`distinct`, `valor_unitario` > 0, `decimal:0,2`).
   - Hoje `RegistrarCompraService` atualiza `valor_compra` e `quantidade_estoque` inline, mas omite `valor_venda` e não carrega `categoria`.
   - A atualização por item dentro do loop após `$compra->itens()->create(...)` garante vínculo direto ao `ItemCompra` efetivamente persistido, execução única por produto e atomicidade na mesma `DB::transaction()`.
   - Verificação de compatibilidade com `CompraTest`: os asserts de `CompraTest` checam `valor_compra` e `quantidade_estoque` — ambos permanecem idênticos, agora com `valor_venda` também coerente com a margem (`15.00` para `produto1` e `10.50` para `produto2`).
4. **Fronteira com Spec 008 (`Entrada no Estoque`)**:
   - `AtualizarProdutoAposCompraService` atualiza exclusivamente os atributos financeiros (`valor_compra` e `valor_venda`), deixando o incremento de `quantidade_estoque` sob coordenação de `RegistrarCompraService` para não misturar responsabilidades nem quebrar a futura evolução da Spec 008.

## Fluxo de Execução e Estratégia Transacional

```text
POST /compras
  └─ CompraRequest::validated()
       └─ CompraController::store()
            └─ RegistrarCompraService::executar($dados)
                 └─ DB::transaction()
                      ├─ 1. Carrega FormaPagamento com itens
                      ├─ 2. Valida unicidade de produto e correspondência de itens
                      ├─ 3. Carrega Produtos com with('categoria')->lockForUpdate()
                      ├─ 4. Calcula totais dos itens e total da compra em centavos
                      ├─ 5. Persiste Compra
                      ├─ 6. Para cada item calculado:
                      │     ├─ 6a. Persiste ItemCompra
                      │     ├─ 6b. AtualizarProdutoAposCompraService::atualizarPorItem($itemCompra, $produto)
                      │     │       ├─ Valida existência do ItemCompra e correspondência com Produto
                      │     │       ├─ Valida valor_unitario (positivo, até 2 casas decimais)
                      │     │       ├─ Obtém categoria vinculada e margem_lucro
                      │     │       ├─ Calcula valor_venda via Produto::calcularValorVendaPorMargem()
                      │     │       └─ Persiste valor_compra e valor_venda no Produto
                      │     └─ 6c. Atualiza quantidade_estoque do Produto (Spec 005/008)
                      └─ 7. Gera ContaPagar por parcela da FormaPagamento
```

- **Atomicidade**: Qualquer exceção nos passos 5, 6a, 6b, 6c ou 7 aciona o rollback automático de `DB::transaction()`, revertendo `compra`, `item_compra`, `produto` (`valor_compra`, `valor_venda`, `quantidade_estoque`) e `conta_pagar`.
- **Prevenção de duplicidade**: A chamada ocorre de forma explícita e síncrona apenas em `RegistrarCompraService::executar()` logo após a criação de cada `ItemCompra` (sem observers implícitos que poderiam disparar novamente em updates ou seeders).

## Estratégia de Testes

- **Unit (`tests/Unit/AtualizarProdutoAposCompraServiceTest.php`)**:
  - Validação defensiva de `valor_unitario` (zero, negativo, >2 casas decimais, texto inválido).
  - Normalização decimal e cálculo exato sem `float` (incluindo margem `0.00%` e arredondamento meio centavo para cima).
  - Rejeição de `ItemCompra` não persistido ou `Produto` divergente de `$itemCompra->produto_id`.
- **Feature (`tests/Feature/AtualizacaoProdutoAposCompraTest.php`)**:
  - Compra válida atualizando `valor_compra` e recalculando `valor_venda` para múltiplos produtos em categorias com margens distintas (incluindo `0.00%` e `0.05` × `30%` → `0.07`).
  - Prova explícita de ausência de média aritmética em compras sucessivas (custo subindo e custo descendo).
  - Recálculo obrigatório de `valor_venda` mesmo quando `valor_unitario` é igual ao `valor_compra` anterior e o `valor_venda` havia sido editado manualmente (Q1:A).
  - Precedência por ordem de registro em compra com data retroativa (Q2:A).
  - Isolamento: produtos fora da compra não sofrem alteração; consultas `GET /compras/{compra}` não reaplicam atualização.
  - Rejeição de compra inválida mantendo `valor_compra` e `valor_venda` inalterados.
  - Rollback transacional completo via trigger SQLite simulando falha no `UPDATE` do segundo produto, confirmando reversão de `compra`, `item_compra`, `conta_pagar`, `valor_compra`, `valor_venda` e `quantidade_estoque`.
  - Continuidade da integração com Spec 001: alterar a margem da categoria após uma compra recalcula `valor_venda` sobre o novo `valor_compra`.

## Project Structure

### Documentation (this feature)

```text
specs/006-atualizacao-produto-compra/
├── checklists/
│   ├── feature-readiness.md
│   └── requirements.md
├── contracts/
│   └── service-and-integration.md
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
└── Services/
    ├── AtualizarProdutoAposCompraService.php   (NOVO — regra financeira da Spec 006)
    └── RegistrarCompraService.php              (MODIFICADO — eager load categoria + delegação atômica para Spec 006)

tests/
├── Feature/
│   └── AtualizacaoProdutoAposCompraTest.php    (NOVO — testes integrados ponta a ponta)
└── Unit/
    └── AtualizarProdutoAposCompraServiceTest.php (NOVO — testes unitários de validação e cálculo)
```

**Structure Decision**: Um único Service de domínio focado (`AtualizarProdutoAposCompraService`) injetado no `RegistrarCompraService` via construtor com valor padrão (`new AtualizarProdutoAposCompraService`) para manter compatibilidade total tanto com resolução via Container do Laravel quanto com instanciação direta. Nenhum Model, Migration, Controller, Request ou View de módulos anteriores precisa ser alterado.

## Riscos e Dependências

- **Dependência direta de Spec 001**: se `AtualizarMargemCategoria::calcularPreco()` mudar de assinatura, `Produto::calcularValorVendaPorMargem()` e `AtualizarProdutoAposCompraService` serão impactados — mitigado pela cobertura de testes Feature e Unit.
- **Dependência direta de Spec 005**: `RegistrarCompraService` é o único orquestrador de compras; futuras funcionalidades de edição/estorno de compra (se vierem a existir fora do escopo atual) deverão reavaliar a política de custo.
- **Concorrência**: mitigada pela manutenção de `lockForUpdate()` ao carregar os produtos na transação de compra.

## Complexity Tracking

Não há violações constitucionais nem complexidade adicional a justificar.
