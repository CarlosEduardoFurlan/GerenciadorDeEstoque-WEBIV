# Modelo de dados — ContaPagar

A tabela `conta_pagar` da Spec 005 armazena uma conta por parcela. A feature usa o esquema existente para contas antigas e novas.

| Coluna | Contrato |
|---|---|
| `id` | Chave primária, usada na rota e na atualização condicional. |
| `documento` | Texto de até 255 caracteres, obrigatório, copiado da compra. |
| `fornecedor_id` | FK obrigatória para `fornecedor.id`, com restrição de exclusão. |
| `compra_id` | FK obrigatória para `compra.id`, com exclusão em cascata. |
| `data_vencimento` | Data obrigatória, calculada a partir da data da compra e dos dias da parcela. |
| `valor` | Decimal obrigatório com precisão 12 e escala 2. |
| `data_pagamento` | Nula na geração. Na baixa, obrigatória como data de calendário em `AAAA-MM-DD`, igual ou anterior à data atual. |
| `situacao` | Texto obrigatório de até 30 caracteres. Começa em `Pendente` e passa a `Paga` apenas com a gravação da data de pagamento. |

O modelo converte datas para objetos de data e valores para decimal com duas casas. A identificação e a atualização de uma conta usam o índice da chave primária. A listagem ordena por `data_vencimento, id` com o esquema já instalado.
