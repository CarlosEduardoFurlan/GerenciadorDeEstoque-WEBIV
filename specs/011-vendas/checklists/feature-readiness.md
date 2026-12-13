# Checklist de revisão — Vendas e e-mail

- **Propósito** Revisar a qualidade dos requisitos de venda e seus efeitos.
- **Criado em** 2026-12-13
- **Feature** [Spec 011](../spec.md)

Os marcadores pertencem ao revisor. Marcar um item indica que o requisito está bem definido para revisão, independentemente do estado da implementação.

## Registro e consistência

- [ ] CHK001 Os campos, os vínculos obrigatórios e as condições para corrigir o formulário estão especificados? [Spec, FR-002]
- [ ] CHK002 A origem do preço, a precisão e o limite dos totais têm critérios verificáveis? [Spec, FR-003]
- [ ] CHK003 O saldo insuficiente, o saldo exato e a disputa pelo último estoque têm resultados definidos? [Spec, FR-004, casos de borda]
- [ ] CHK004 O resultado de falha parcial e reenvio está definido para venda, estoque, contas e solicitação de envio? [Spec, FR-006, SC-002]

## Contas e confirmação

- [ ] CHK005 Quantidade de contas, vencimento, percentuais, ajuste de centavos e vínculo à venda estão definidos? [Spec, FR-005, casos de borda]
- [ ] CHK006 O requisito de e-mail especifica destinatário, conteúdo e comportamento após falha de entrega? [Spec, FR-007, US2]
- [ ] CHK007 A responsabilidade pela geração das contas e a entrega futura de baixa e relatório estão delimitadas? [Spec, FR-005, premissas]

## Consulta

- [ ] CHK008 A autenticação, o estado vazio, a ordem da lista, o tamanho de página e os dados do detalhe têm critérios de aceitação? [Spec, FR-001, FR-008, US3]
- [ ] CHK009 O comportamento de exclusão de cadastros vinculados está definido? [Spec, FR-009]
