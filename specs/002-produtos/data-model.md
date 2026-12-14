# Data Model: Produtos

## `produto`

Representa um produto cadastrado no catálogo e vinculado a uma categoria.

| Campo | Tipo no banco | Tipo lógico | Regras e restrições |
|---|---|---|---|
| `id` | `bigint` (PK auto-increment) | inteiro | chave primária autogerada |
| `descricao` | `varchar(255)` | texto | obrigatório; máximo 255 caracteres; indexado para ordenação |
| `valor_compra` | `decimal(12, 2)` | monetário | obrigatório; estritamente positivo (`> 0`); até 2 casas decimais; sem `FLOAT` |
| `valor_venda` | `decimal(12, 2)` | monetário | obrigatório; estritamente positivo (`> 0`); até 2 casas decimais; sem `FLOAT` |
| `categoria_id` | `bigint` (FK) | inteiro | obrigatório; referencia `categoria.id` com `restrictOnDelete()`; indexado |
| `quantidade_estoque` | `integer` | inteiro | obrigatório; inteiro não negativo (`>= 0`) |
| `arquivo` | `varchar(255)` | texto/caminho | opcional (`nullable`); caminho relativo no disco `public` (ex.: `produtos/<hash>.png`) |
| `created_at` | `timestamp` | data/hora | padrão Laravel |
| `updated_at` | `timestamp` | data/hora | padrão Laravel |

## Relacionamentos Eloquent

- **`Produto::categoria()` (`BelongsTo`)**: cada produto pertence obrigatoriamente a uma `Categoria` via `categoria_id`.
- **`Categoria::produtos()` (`HasMany`)**: cada categoria possui zero ou muitos `Produto` via `categoria_id`.

## Regras de validação (`ProdutoRequest`)

| Campo | Regras |
|---|---|
| `descricao` | `required`, `string`, `max:255` |
| `valor_compra` | `required`, `numeric`, `gt:0`, `max:9999999999.99`, `decimal:0,2` |
| `valor_venda` | `required`, `numeric`, `gt:0`, `max:9999999999.99`, `decimal:0,2` |
| `categoria_id` | `required`, `integer`, `exists:categoria,id` |
| `quantidade_estoque` | `required`, `integer`, `min:0` |
| `arquivo` | `nullable`, `file`, `mimes:jpg,jpeg,png,webp,pdf`, `max:2048` |
| `remover_arquivo` | `nullable`, `boolean` |

## Integração com a Spec 001 (`Categoria`)

- A exclusão de uma `Categoria` que possua ao menos um `Produto` é bloqueada tanto na camada de aplicação (`CategoriaController::destroy`) quanto por integridade referencial no banco (`restrictOnDelete()`).
- A alteração de `categoria.margem_lucro` aciona `AtualizarMargemCategoria::atualizar()`, recalculando `produto.valor_venda` de todos os produtos com `produto.categoria_id = categoria.id` usando aritmética inteira de centavos.

## Transições de estado do produto e do anexo

- **Criar (sem arquivo)**: valida entrada → cria `produto` com `arquivo = null`.
- **Criar (com arquivo)**: valida entrada → armazena arquivo em `public/produtos` → cria `produto` com caminho salvo; se falhar no banco, apaga o arquivo recém-gravado.
- **Alterar (mantendo anexo)**: valida entrada → atualiza campos mantendo `arquivo` atual.
- **Alterar (substituindo anexo)**: valida entrada → armazena novo arquivo → atualiza `produto` → apaga arquivo antigo do disco `public`.
- **Alterar (removendo anexo)**: valida entrada com `remover_arquivo = 1` → atualiza `produto` com `arquivo = null` → apaga arquivo antigo do disco `public`.
- **Excluir**: remove registro de `produto` em transação → apaga `arquivo` do disco `public` caso presente; a `Categoria` vinculada permanece inalterada.
