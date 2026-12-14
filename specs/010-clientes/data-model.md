# Data Model: Clientes

## `cliente`

Representa um cliente cadastrado no sistema de vendas.

| Campo | Tipo no banco | Tipo lógico | Regras e restrições |
|---|---|---|---|
| `id` | `bigint` (PK auto-increment) | inteiro | chave primária autogerada |
| `nome` | `varchar(255)` | texto | obrigatório; máximo 255 caracteres; indexado para ordenação alfabética |
| `documento` | `varchar(30)` | texto | obrigatório; máximo 30 caracteres; texto livre (sem validação algorítmica de CPF/CNPJ e sem índice `unique`) |
| `email` | `varchar(255)` | texto/e-mail | obrigatório; formato de e-mail válido (`email:rfc`); máximo 255 caracteres; sem índice `unique` |
| `endereco` | `varchar(255)` | texto | obrigatório; máximo 255 caracteres |
| `telefone` | `varchar(30)` | texto | obrigatório; máximo 30 caracteres; texto livre |
| `created_at` | `timestamp` | data/hora | padrão Laravel |
| `updated_at` | `timestamp` | data/hora | padrão Laravel |

## Regras de validação (`ClienteRequest`)

| Campo | Regras |
|---|---|
| `nome` | `required`, `string`, `max:255` |
| `documento` | `required`, `string`, `max:30` |
| `email` | `required`, `string`, `email:rfc`, `max:255` |
| `endereco` | `required`, `string`, `max:255` |
| `telefone` | `required`, `string`, `max:30` |

## Relacionamentos e contrato com Specs futuras (011 e 012)

- **Escopo atual (Spec 010)**: `Cliente` não declara relacionamentos Eloquent para models ainda inexistentes (`Venda` e `ContaReceber`), preservando independência total da feature.
- **Contrato previsto para Spec 011 (Vendas e E-mail)**: a futura tabela de vendas (`venda`) referenciará `cliente.id` (esperado `cliente_id` com integridade referencial) e utilizará `cliente.email` para envio do comprovante da venda.
- **Contrato previsto para Spec 012 (Contas a Receber)**: a futura tabela de contas a receber (`conta_receber`) referenciará `cliente.id` (esperado `cliente_id` com integridade referencial).
- **Observação obrigatória**: os nomes definitivos das tabelas e colunas das Specs 011 e 012 deverão ser confirmados nas respectivas especificações antes da integração.

## Estados e transições

- **Criar**: valida os 5 campos obrigatórios em `ClienteRequest` → persiste novo registro em `cliente`.
- **Consultar**: lista paginada de 10 em 10 ordenada por `nome` e `id`; consulta individual por route model binding (`404` se inexistente).
- **Alterar**: valida os 5 campos obrigatórios em `ClienteRequest` → atualiza o registro existente sem duplicidade; dados inválidos preservam o estado anterior intacto.
- **Excluir**: em `DB::transaction()`, verifica defensivamente se existem vínculos em `venda` ou `conta_receber` (somente quando cada tabela e coluna `cliente_id` existirem); sem vínculos, exclui o registro; com vínculos, cancela a exclusão e mantém o registro intacto.
