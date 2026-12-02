# Research — Compras

- Laravel MVC convencional é suficiente para telas de cadastro/listagem/detalhes.
- `RegistrarCompraService` concentra a transação porque uma compra altera quatro agregados: compra, itens, produtos e contas a pagar.
- SQLite e migrations são obrigatórios; valores financeiros usam `decimal`, nunca `float`.
- A forma de pagamento já possui itens com porcentagem e dias; a compra reutiliza esse contrato e não cria uma segunda regra de parcelamento.
- A atualização de custo usa o último valor unitário da compra, conforme clarificação vigente; a antiga média aritmética não será implementada.
