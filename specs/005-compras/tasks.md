# Tasks — Compras

- [x] T001 Criar migrations de `compra`, `item_compra` e `conta_pagar`.
- [x] T002 Criar models e relações Eloquent de Compra, ItemCompra e ContaPagar; adicionar relações em Produto, Fornecedor e FormaPagamento.
- [x] T003 Criar testes de domínio para cálculo de itens, total, parcelas, arredondamento e atualização de custo/estoque.
- [x] T004 Criar `CompraRequest` com validação de campos e itens distintos; o parcelamento é independente das linhas de produtos.
- [x] T005 Criar `RegistrarCompraService` com transação atômica, cálculo backend, atualização de produtos e geração de contas Pendente.
- [x] T006 Criar controller e rotas autenticadas para index, create, store e show.
- [x] T007 Criar telas Blade do formulário, listagem paginada e detalhes.
- [x] T008 Cobrir autenticação, validação, rollback, integração com 002/003/004 e paginação em testes Feature.
- [x] T009 Executar quickstart, suíte completa, Pint e revisão de convergência.

## Correção de integração — independência entre produtos e parcelas

- [x] T010 Remover a validação que igualava linhas de produtos e parcelas da compra.
- [x] T011 Ajustar o formulário para adicionar/remover produtos independentemente da forma de pagamento.
- [x] T012 Atualizar Spec e contrato para definir parcelas sobre o total da compra.
- [ ] T013 Atualizar a cobertura automatizada para produto único com pagamento parcelado e múltiplos produtos com uma parcela.
- [ ] T014 Executar os testes e a validação final da correção.
