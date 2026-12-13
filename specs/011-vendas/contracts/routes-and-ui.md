# Contrato de rotas, formulário e confirmação

| Método e caminho | Rota | Resposta |
| --- | --- | --- |
| `GET /vendas` | `vendas.index` | Lista paginada de 10 vendas |
| `GET /vendas/nova` | `vendas.create` | Formulário com cliente, data, forma e itens |
| `POST /vendas` | `vendas.store` | Redirecionamento para a venda confirmada ou retorno ao formulário com os erros |
| `GET /vendas/{venda}` | `vendas.show` | Cabeçalho, itens e contas a receber, ou 404 para venda inexistente |

Todas as rotas exigem sessão autenticada. Visitantes são encaminhados ao login.

## Campos de registro

- `chave_registro` UUID gerado ao abrir o formulário, mantido durante uma correção.
- `documento` texto obrigatório com até 255 caracteres.
- `cliente_id` e `forma_pagamento_id` IDs de cadastros existentes.
- `data` data no formato `AAAA-MM-DD`.
- `itens` uma ou mais linhas de `produto_id` e `quantidade`. Quantidade inteira entre 1 e 4.294.967.295, sujeita ao estoque. Produtos únicos na venda.

A interface mostra o preço e o saldo do catálogo para orientar a escolha. O preço, os subtotais e o total são calculados no servidor. Reenviar a chave de uma venda confirmada volta ao detalhe original. O formulário oferece mensagens associadas aos campos e um resumo de erros.

## Confirmação por e-mail

- Destinatário registrado no cadastro do cliente ao confirmar a venda.
- Assunto `Confirmação da venda {documento}`.
- Corpo com documento, cliente, data, forma de pagamento, descrição dos produtos, quantidades, valores unitários e totais, total da venda e parcelas com vencimentos e valores.
- A interface indica o enfileiramento do e-mail após o registro. O worker pode repetir a entrega em caso de falha de transporte.
