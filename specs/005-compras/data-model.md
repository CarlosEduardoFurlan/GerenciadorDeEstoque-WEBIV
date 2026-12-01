# Data Model — Compras

## Compra (`compra`)

- `id` bigint primary key
- `documento` string(255), obrigatório
- `fornecedor_id` foreign key obrigatória para `fornecedor.id`, restrict on delete
- `data` date, obrigatório
- `forma_pagamento_id` foreign key obrigatória para `forma_pagamento.id`, restrict on delete
- `valor` decimal(12,2), obrigatório
- timestamps

## ItemCompra (`item_compra`)

- `id` bigint primary key
- `compra_id` foreign key para `compra.id`, cascade on delete
- `produto_id` foreign key para `produto.id`, restrict on delete
- `quantidade` unsigned integer
- `valor_unitario` decimal(12,2)
- `valor_total` decimal(12,2)
- unique (`compra_id`, `produto_id`)
- timestamps

## ContaPagar (`conta_pagar`)

- `id` bigint primary key
- `documento` string(255)
- `fornecedor_id` foreign key para `fornecedor.id`, restrict on delete
- `compra_id` foreign key para `compra.id`, cascade on delete
- `data_vencimento` date
- `valor` decimal(12,2)
- `data_pagamento` date nullable
- `situacao` string(30), default `Pendente`
- timestamps

## Relationships

- Fornecedor has many compras and contas a pagar.
- FormaPagamento has many compras.
- Compra belongs to fornecedor and forma de pagamento, has many itens e contas a pagar.
- ItemCompra belongs to compra and produto.
- Produto has many itens de compra.
- ContaPagar belongs to fornecedor and compra.
