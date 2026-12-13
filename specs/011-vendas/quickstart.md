# Verificar a Spec 011

## Preparar o ambiente

Use PHP 8.3+ com PDO SQLite, Composer e Node. Se for a primeira execução, siga a [configuração do projeto](../../README.md) para instalar dependências e gerar a chave da aplicação.

```bash
php artisan migrate
npm run build
php artisan test --filter=VendaTest
php artisan test
```

Em terminais separados, inicie a aplicação e o worker da fila de e-mails de vendas.

```bash
php artisan serve
php artisan queue:work vendas
```

Para validar localmente, `MAIL_MAILER=log` grava a mensagem em `storage/logs/laravel.log`. Para entregar ao cliente, configure o transporte de e-mail do ambiente e mantenha o worker ativo. Se as três tentativas acabarem, use `php artisan queue:failed` para identificar a tarefa e `php artisan queue:retry <id>` para reenfileirá-la depois de corrigir o transporte.

## Exercitar a interface

1. Entre na aplicação. Cadastre um cliente com e-mail, dois produtos com estoque e uma forma de pagamento com percentuais `33,33%`, `33,33%` e `33,34%` para `0`, `30` e `60` dias.
2. Pelo menu **Vendas**, abra **Nova venda**, informe documento, cliente, data, forma de pagamento e dois produtos com quantidades válidas. Confirme que a venda aparece no detalhe, que o estoque baixou, que há três contas a receber e que a soma delas confere com o total.
3. Confira no log o destinatário, o documento, os itens, o total e os vencimentos. Atualize um preço de catálogo e confira que o detalhe conserva o preço original.
4. Tente salvar outra venda com um item válido seguido de um item acima do estoque. Confira o erro no produto, os demais dados preenchidos e o saldo anterior dos dois produtos.
5. Confira o estado vazio em uma base sem vendas. Com 11 registros, confira 10 na primeira página e 1 na segunda. Em uma janela desconectada, acesse `/vendas` e confira o redirecionamento para login.

Os testes automatizados também cobrem reenvio, falha no processamento financeiro, persistência da fila e seus dados durante alterações de cadastro.
