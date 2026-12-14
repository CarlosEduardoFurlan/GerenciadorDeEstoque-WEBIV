# Quickstart — Compras

1. Execute `php artisan migrate:fresh`.
2. Crie usuário e faça login.
3. Cadastre fornecedor, forma de pagamento com dois itens (50% em 30 dias e 50% em 60 dias), categoria e produto.
4. Acesse `/compras/nova` e registre uma compra com dois produtos ou uma forma de pagamento compatível.
5. Confirme na listagem e nos detalhes o total, os itens e duas contas `Pendente`.
6. Confirme que o estoque aumentou e que o valor de compra dos produtos foi atualizado.
7. Tente enviar item repetido, quantidade inválida ou dados ausentes; a compra não deve ser gravada.
