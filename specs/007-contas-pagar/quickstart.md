# Quickstart — Contas a pagar

Com a aplicação e as migrations instaladas, entre com um usuário do Breeze.

1. Acesse **Contas a pagar** no menu. Em um banco vazio, confira a mensagem de lista vazia.
2. Cadastre um fornecedor, uma categoria, dois produtos e uma forma de pagamento de duas parcelas de 50%, com 30 e 60 dias. Registre uma compra com os dois produtos e total de R$ 100,01.
3. Em **Contas a pagar**, confira duas parcelas pendentes de R$ 50,00 e R$ 50,01 e vencimentos calculados a partir da data da compra. Abra a compra pelo link da parcela.
4. Abra **Dar baixa** em uma parcela. Confirme os dados, informe uma data até hoje e confirme. Confira a situação **Paga** e a data registrada tanto na listagem quanto no detalhe da compra. A outra parcela continua pendente.
5. Tente enviar uma data futura na segunda parcela e reenviar a baixa da primeira. A data inválida gera erro de validação e a segunda baixa preserva a data original.
6. Com 11 contas, confira 10 linhas na primeira página e a última na segunda. Encerre a sessão e confira o redirecionamento ao login.

Os cenários são reproduzidos em `php artisan test --filter=ContaPagarTest`. Com a configuração local pronta, execute também `php artisan test`.
