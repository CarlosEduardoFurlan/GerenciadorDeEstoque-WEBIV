# Spec 007 — Contas a pagar

- **Branch** `007-contas-pagar`
- **Data** 2026-12-06
- **Fonte** Seção DE COMPRA do detalhamento vigente e Spec 005.

## US1 — Consultar parcelas (P1)

Como usuário autenticado, quero consultar as parcelas geradas nas compras para identificar pagamentos pendentes e realizados.

1. Ao registrar uma compra válida, cada parcela da forma de pagamento aparece em Contas a pagar com a mesma origem, vencimento e valor gerados pela compra.
2. Ao abrir a listagem, vejo documento, fornecedor, link para a compra, vencimento, valor, situação e data de pagamento quando houver. A lista é ordenada por vencimento crescente e, em caso de empate, por ID crescente.
3. Com 11 contas, a primeira página exibe 10 e a segunda exibe a restante. Com zero contas, a tela informa que ainda não há contas a pagar.

## US2 — Dar baixa em uma parcela (P1)

Como usuário autenticado, quero registrar a data de pagamento de uma parcela para atualizar sua situação.

1. Posso abrir o formulário de baixa pelo menu de Contas a pagar ou pelo detalhe da compra, confirmar a conta e informar a data de pagamento, sugerida como a data atual.
2. Ao confirmar uma data válida para uma conta pendente, retorno à lista com confirmação. A conta passa a exibir a situação `Paga` e a data informada na lista e no detalhe da compra.
3. Se a data estiver ausente, inválida ou no futuro, o formulário apresenta o erro e mantém a conta como estava.
4. Se a conta já foi paga, o formulário fica indisponível. Uma tentativa direta ou repetida de baixa informa que ela já foi baixada e preserva a data registrada. Uma conta inexistente retorna 404 para o usuário autenticado.
5. Visitantes são encaminhados ao login ao tentar listar contas, abrir o formulário ou enviar a baixa.

## Clarificações adotadas

- Cada parcela começa `Pendente` e permanece assim até a baixa integral. Vencimento passado, por si só, mantém a situação `Pendente`.
- A baixa grava a data efetiva do pagamento, que pode anteceder o vencimento e deve ser igual ou anterior à data atual do sistema. O vencimento segue a regra da Spec 005, somando os dias corridos definidos pela forma de pagamento à data da compra.
- O fluxo registra pagamentos já realizados. Estorno, pagamentos parciais e cadastro avulso ficam fora desta entrega.

## Requisitos

- **FR-001** Reutilizar a geração transacional da compra. Cada item da forma de pagamento gera uma conta `Pendente`, sem data de pagamento, e a soma das parcelas corresponde ao total da compra.
- **FR-002** Listar as contas geradas, inclusive as anteriores à entrega da feature, com os dados e a ordem de US1 e paginação de 10 registros.
- **FR-003** Exibir a ação de baixa para contas pendentes e apresentar a situação e a data de pagamento na lista e na compra.
- **FR-004** Validar a data de pagamento obrigatória no formato `AAAA-MM-DD`, como data de calendário igual ou anterior a hoje.
- **FR-005** Persistir situação `Paga` e data de pagamento em uma única operação, permitindo somente a primeira baixa e preservando os demais dados da parcela e da compra.
- **FR-006** Restringir consulta e baixa a usuários autenticados.

## Critérios de sucesso

- **SC-001** Uma compra parcelada tem todas as parcelas visíveis com vencimentos corretos e valores que somam o total registrado.
- **SC-002** Após a baixa de uma parcela, o pagamento aparece em ambas as telas e as outras parcelas permanecem pendentes.
- **SC-003** Entradas inválidas e envios repetidos preservam o estado persistido.
