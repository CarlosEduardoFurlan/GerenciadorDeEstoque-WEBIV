# Quickstart — Compras

1. Execute `php artisan migrate:fresh`.
2. Crie usuário e faça login.
3. Cadastre fornecedor, forma de pagamento com dois itens (50% em 30 dias e 50% em 60 dias), categoria e produto.
4. Registre uma compra com um produto e uma forma de pagamento de duas parcelas; depois registre outra compra com dois produtos e uma forma de pagamento à vista.
5. Confirme que cada compra gera as parcelas da forma de pagamento, independentemente da quantidade de produtos, e que os totais e o estoque estão corretos.
6. Confirme que o estoque aumentou e que o valor de compra dos produtos foi atualizado.
7. Tente enviar item repetido, quantidade inválida ou dados ausentes; a compra não deve ser gravada.
