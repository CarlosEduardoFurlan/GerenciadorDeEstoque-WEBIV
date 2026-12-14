# Contrato web — Contas a pagar

| Método | Caminho | Nome | Comportamento |
|---|---|---|---|
| GET | `/contas-pagar` | `contas-pagar.index` | Exibe 10 contas por página, com opção de baixa nas pendentes e link para a compra. |
| GET | `/contas-pagar/{contaPagar}/baixa` | `contas-pagar.baixa.form` | Identifica a parcela, apresenta o valor e sugere a data atual. |
| PATCH | `/contas-pagar/{contaPagar}/baixa` | `contas-pagar.baixa` | Valida `data_pagamento` e registra a baixa. O formulário Blade envia CSRF e identifica o método PATCH. |

Visitantes são redirecionados ao login. Para usuários autenticados, uma conta inexistente retorna 404. Data inválida devolve o formulário com feedback. Sucesso e tentativa de baixa de uma conta já paga voltam à lista com a mensagem correspondente.
