# Modelo de dados — Vendas

## `venda`

| Campo | Tipo e restrições |
| --- | --- |
| `id` | PK inteira |
| `chave_registro` | UUID único, identifica submissões repetidas |
| `documento` | Texto obrigatório, até 255 caracteres |
| `cliente_id` | FK `cliente.id`, indexada, exclusão restrita |
| `data` | Data da venda, índice composto `(data, id)` para ordenação e consultas por período |
| `forma_pagamento_id` | FK `forma_pagamento.id`, indexada, exclusão restrita |
| `valor` | Decimal (12,2), soma dos itens |
| `created_at`, `updated_at` | Datas de auditoria Laravel |

## `item_venda`

| Campo | Tipo e restrições |
| --- | --- |
| `id` | PK inteira |
| `venda_id` | FK `venda.id`, exclusão restrita |
| `produto_id` | FK `produto.id`, indexada, exclusão restrita |
| `quantidade` | Inteiro positivo, limitado ao saldo e à capacidade do cadastro de estoque |
| `valor_unitario`, `valor_total` | Decimais (12,2), preço vigente copiado e subtotal |
| `created_at`, `updated_at` | Datas de auditoria Laravel |

Índice único `(venda_id, produto_id)` impede itens duplicados e atende a consulta por venda.

## `conta_receber`

| Campo | Tipo e restrições |
| --- | --- |
| `id` | PK inteira |
| `documento` | Documento da venda, obrigatório |
| `cliente_id` | FK `cliente.id`, indexada, exclusão restrita |
| `venda_id` | FK `venda.id`, indexada, exclusão restrita |
| `data_vencimento` | Data da venda acrescida dos dias da parcela, indexada |
| `valor` | Decimal (12,2), parcela calculada |
| `data_pagamento` | Data opcional, iniciada vazia para a Spec 012 |
| `created_at`, `updated_at` | Datas de auditoria Laravel |

As relações `Venda::itens()` e `Venda::contasReceber()` são 1:N. A tarefa de e-mail usa `jobs` e a recuperação usa `failed_jobs`, já existentes.
