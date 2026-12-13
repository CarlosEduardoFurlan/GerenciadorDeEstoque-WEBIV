# Pesquisa — Vendas e e-mail

## Estoque e repetição de uma submissão

- **Decisão** — Usar uma chave UUID única por formulário. A primeira operação dentro da transação tenta inserir o cabeçalho com `createOrFirst`. A atualização de estoque condiciona o decremento ao saldo disponível.
- **Motivo** — No SQLite, a primeira escrita reserva a transação de escrita antes das leituras do catálogo. O índice único resolve a concorrência entre reenvios. `DB::transaction` permite novas tentativas para erros de concorrência reconhecidos.
- **Alternativas avaliadas** — A verificação antes de persistir seria vulnerável a requisições concorrentes. `lockForUpdate` em uma consulta não fornece bloqueio por linha no SQLite.

## Preço e contas a receber

- **Decisão** — Copiar `produto.valor_venda`, multiplicar e somar em centavos inteiros com verificação de limites. Seguir a interpretação de `dia` e percentuais da Spec 004. Aplicar o ajuste à última parcela de percentual positivo.
- **Motivo** — Preserva o valor histórico, garante soma exata e respeita as formas existentes que permitem 0%. A ordem por dia e ID vem da relação de itens da forma de pagamento.
- **Alternativas avaliadas** — Aceitar preço digitado mudaria a política de preços. Usar ponto flutuante introduziria erro de arredondamento.

## Envio e recuperação

- **Decisão** — Usar um Mailable enfileirado com os dados da confirmação copiados na hora do registro e a conexão de fila `vendas`. Ela usa a conexão padrão de banco, a tabela `jobs` e a fila `vendas`, com persistência imediata dentro da transação da venda.
- **Motivo** — Outra conexão só pode consumir a tarefa após o commit. Um rollback apaga a tarefa junto com a venda. Alterações posteriores nos cadastros não afetam a mensagem. Em caso de falha no transporte, o worker pode repetir o envio.
- **Alternativas avaliadas** — Envio síncrono mantém o banco ocupado durante acesso externo. Agendar somente após o commit abre uma janela em que a venda é confirmada e uma falha pode impedir a persistência da tarefa.
- **Limite** — A fila faz novas tentativas se o envio falhar. Uma interrupção depois de o transporte aceitar a mensagem e antes de a fila registrar a conclusão pode causar reentrega do e-mail.
