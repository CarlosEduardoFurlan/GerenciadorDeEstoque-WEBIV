# Contract — Compras

| Método | Rota | Nome | Resultado |
|---|---|---|---|
| GET | `/compras` | `compras.index` | listagem paginada |
| GET | `/compras/nova` | `compras.create` | formulário de compra |
| POST | `/compras` | `compras.store` | valida e registra compra atomicamente |
| GET | `/compras/{compra}` | `compras.show` | detalhes, itens e contas |

Form fields:

- `documento`: obrigatório, texto até 255 caracteres;
- `fornecedor_id`: obrigatório e existente;
- `data`: obrigatório, data válida;
- `forma_pagamento_id`: obrigatório e existente;
- `itens[]`: obrigatório, um item por parcela, produto sem repetição, quantidade inteira positiva e valor unitário positivo.

Ao selecionar um produto, o formulário preenche `valor_unitario` com o `produto.valor_compra` atual. O campo permanece editável para registrar o preço efetivamente praticado na compra.

The server calculates `valor_total` per item and `valor` for the purchase. The browser may display previews, but cannot define financial totals.
