# Data Model: Spec 012 — Contas a Receber

`Venda`, `ContaReceber` e relacionamentos são propriedade da Spec 011. Schema confirmado em `database/migrations/2026_12_13_000013_create_conta_receber_table.php`; a Spec 012 não cria tabelas, migrations ou relações duplicadas.

| Dado | Uso | Origem esperada |
|---|---|---|
| ID da parcela | Rota e baixa condicional | ContaReceber |
| `documento` | Exibição | `conta_receber.documento` |
| Cliente | Exibição | `ContaReceber::cliente()` via `cliente_id` |
| Venda | Vínculo e filtro | ContaReceber → Venda |
| Data da venda | Período inclusivo | `Venda::data` |
| `data_vencimento` | Ordenação e classificação | `conta_receber.data_vencimento` |
| `valor` decimal(12,2) | Exibição e soma | `conta_receber.valor` |
| `data_pagamento` date nullable | Baixa e classificação de pago | `conta_receber.data_pagamento` |

Relações confirmadas: `ContaReceber::cliente()` e `ContaReceber::venda()` são `BelongsTo`; `Venda::contasReceber()` é `HasMany`, ordenada por vencimento e ID. `Venda::data` e as datas de `ContaReceber` são casts `immutable_date`. A tabela não possui `situacao`; `data_pagamento` preenchida significa parcela paga.

A baixa só grava a primeira data válida e não altera valor, vencimento, venda ou cliente. A geração das parcelas ocorre na transação `RegistrarVendaService::executar()`; a baixa é uma atualização posterior. As FKs de `cliente_id` e `venda_id` usam `restrictOnDelete()`. Totais monetários devem preservar escala 2 e usar centavos.
