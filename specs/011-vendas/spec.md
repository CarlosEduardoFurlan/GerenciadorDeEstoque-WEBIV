# Especificação de feature — Vendas e e-mail

- **Branch** `feature/011-vendas`
- **Criada em** 2026-12-13
- **Status** Implementada
- **Origem** Requisitos DE VENDA em [Contexto do projeto](../../Docs/CONTEXTO.md) e [guia do Integrante 3](../../Docs/Sprints/INTEGRANTE-3-SPECS-003-007-011.md).

## Clarificações

### Sessão de 2026-12-13

- **Estoque insuficiente** — A decisão adotada para a 011 é rejeitar a venda inteira e indicar o produto sem saldo suficiente.
- **Parcelamento** — A Spec 004 já define o dia como intervalo após a data da operação, exige um item de forma de pagamento por parcela e total de 100%. Uma venda pode ter qualquer número de itens de produto, independentemente do número de parcelas.
- **Preço e envio** — O preço vem do cadastro vigente na confirmação. A entrega do e-mail pode ser repetida após uma falha de transporte, sem repetir a venda.

## Cenários de uso e testes

### US1 — Registrar uma venda (P1)

Como usuário autenticado, quero registrar uma venda para manter os itens, o estoque e as parcelas em dia.

**Teste independente** Criar uma venda com dois produtos e uma forma de pagamento de três parcelas.

1. Dado um cliente, produtos em estoque e uma forma válida, ao confirmar a venda, o sistema exibe o detalhe, desconta as quantidades vendidas e gera as três parcelas.
2. Dado que um dos produtos tem estoque insuficiente, ao tentar salvar, o sistema informa o item afetado, preserva o formulário e desfaz todas as alterações da tentativa.
3. Dados campos inválidos ou produtos repetidos, ao enviar o formulário, o sistema mostra os erros e mantém os valores válidos para correção.
4. Dado um formulário já confirmado, ao reenviar a mesma solicitação, o sistema abre a venda existente sem repetir seus efeitos.

### US2 — Receber a confirmação da venda (P1)

Como cliente, quero receber um e-mail com o resumo da venda para conferir produtos, valores e vencimentos.

**Teste independente** Registrar uma venda e conferir o e-mail destinado ao endereço do cliente.

1. Após a confirmação, o envio usa o endereço cadastrado e os dados da venda no momento do registro.
2. Se a venda falhar, o cliente não recebe confirmação.
3. Se o transporte estiver temporariamente indisponível, a venda continua registrada e o envio pode ser retomado sem registrar outra venda.

### US3 — Consultar vendas registradas (P2)

Como usuário autenticado, quero listar vendas e abrir seus detalhes para conferir o que foi vendido e o parcelamento gerado.

**Teste independente** Criar 11 vendas, consultar as duas páginas e abrir um detalhe pelo menu Vendas.

1. A lista exibe as vendas mais recentes primeiro, com até 10 por página.
2. O detalhe apresenta cabeçalho, itens e parcelas. Se o preço do produto mudar depois, o detalhe conserva os valores registrados na venda.
3. Sem vendas cadastradas, a lista exibe uma mensagem e oferece acesso ao formulário de registro.

### Casos de borda

- Estoque exatamente igual à quantidade permite a venda e termina em zero. Se duas vendas disputarem as últimas unidades, só confirma a venda que encontrar saldo suficiente.
- Uma parcela com zero dias vence na data da venda. Uma parcela de 0% registra valor zero. A última parcela de percentual positivo absorve a diferença de centavos.
- Uma forma cadastrada com quantidade de parcelas, percentuais ou vencimentos inconsistentes impede o registro e apresenta erro no formulário.
- Um valor total acima de R$ 9.999.999.999,99 impede o registro e apresenta erro no formulário.
- Um produto com preço de venda não positivo impede o registro e apresenta erro no item.

## Requisitos

### Requisitos funcionais

- **FR-001** — Exigir autenticação para registrar, listar e consultar vendas e disponibilizar o acesso pelo menu.
- **FR-002** — Validar documento de até 255 caracteres, cliente existente, data válida, forma de pagamento existente e pelo menos um item. Cada item exige produto existente e único na venda e quantidade inteira positiva. Preservar os dados válidos na correção.
- **FR-003** — Registrar preço de venda vigente do produto como valor unitário, multiplicar pela quantidade, gravar os totais de cada item e somar o total da venda. Valores monetários têm precisão de centavos e o total respeita o limite informado nos casos de borda.
- **FR-004** — Descontar o estoque de cada produto exclusivamente na quantidade vendida. Rejeitar uma venda inteira se qualquer item exceder o saldo disponível e informar o produto ao usuário.
- **FR-005** — Gerar uma conta a receber por item da forma de pagamento, vinculada à venda e ao cliente, com o documento da venda, vencimento, valor e data de pagamento vazia. Aplicar os percentuais válidos sobre o total e truncar as frações de centavo antes de aplicar o ajuste final. Somar os dias à data da venda.
- **FR-006** — Confirmar venda, itens, estoque, contas e solicitação de envio como uma operação indivisível. Repetir a submissão confirmada sem duplicar registros, baixa de estoque ou solicitação de envio.
- **FR-007** — Enviar ao endereço cadastrado do cliente um e-mail após a confirmação com documento, cliente, data, forma de pagamento, itens, quantidades, valores, total e parcelas. Permitir nova tentativa de envio se houver falha de transporte.
- **FR-008** — Listar vendas em ordem decrescente de data e, em caso de empate, da ordem de registro, com 10 por página. Exibir o cabeçalho, os itens e as parcelas de cada venda em seu detalhe.
- **FR-009** — Preservar os vínculos de vendas confirmadas ao tentar excluir clientes, produtos ou formas de pagamento referenciados. Informar o impedimento ao usuário.

### Entidades

- **Venda** — Documento, cliente, data, forma de pagamento e total.
- **Item de venda** — Venda, produto, quantidade, valor unitário e total do item.
- **Conta a receber** — Documento, cliente, venda, vencimento, valor e data de pagamento.

## Critérios de sucesso

- **SC-001** — Uma venda com dois produtos e três parcelas baixa a quantidade correta dos dois produtos, registra três contas e produz um total de parcelas igual ao da venda, até o centavo.
- **SC-002** — Em cada cenário de rejeição, ficam zero registros ou alterações parciais. Dois envios do mesmo formulário confirmado produzem uma venda e uma solicitação de envio.
- **SC-003** — Em ambiente de teste com transporte disponível, é entregue uma confirmação com os dados registrados para cada venda confirmada.
- **SC-004** — Com 11 vendas, a primeira página exibe 10 e a segunda exibe 1. Cada detalhe exibe os valores originais de seus itens e parcelas.

## Premissas e escopo

- Clientes, produtos, formas de pagamento e autenticação já existem. Todos os usuários autenticados usam o mesmo fluxo de vendas.
- O usuário informa o documento. Compradores podem ter vendas distintas com o mesmo documento comercial. O reenvio do formulário é identificado separadamente.
- Esta entrega permite registrar e consultar. A baixa e o relatório de contas a receber pertencem à Spec 012.
- O ambiente de execução fornece um meio de entrega de e-mail ao cliente.
