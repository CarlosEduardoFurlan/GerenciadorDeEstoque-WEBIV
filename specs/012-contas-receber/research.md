# Research: Spec 012

- Constitution e `Docs/CONTEXTO.md` exigem baixa e relatório por período da data da venda, com totais de pagos, não pagos vencidos e não pagos a vencer.
- Integrante 4 é responsável pela Spec 012.
- Spec 007 valida data de baixa até hoje e protege a primeira baixa por atualização condicional.
- Specs 010 e 011 estão integradas em `development` e na branch desta feature.
- `conta_receber` possui `documento`, `cliente_id`, `venda_id`, `data_vencimento`, `valor` decimal(12,2) e `data_pagamento` nullable; não possui `situacao`.
- `ContaReceber` relaciona-se com `Cliente` e `Venda`; `Venda::data` é `immutable_date`, e `RegistrarVendaService` gera parcelas dentro da transação da venda.

## Decisões provisórias

1. Spec 011 cria parcelas; Spec 012 consulta, baixa e totaliza.
2. Data da baixa segue o padrão da Spec 007.
3. `data_pagamento` indica pagamento; vencimento anterior a hoje é vencido; hoje ou futuro está a vencer.
4. Intervalo inclusivo filtra `venda.data`; totais usam o valor de cada parcela.
5. Totais devem preservar centavos.
6. Pagamento é derivado exclusivamente de `data_pagamento`, conforme schema integrado; não adicionar coluna `situacao`.

## Integração revisada

Schema e relações foram confirmados em 2026-12-13. Não implementar geração de parcelas, e-mail ou venda.
