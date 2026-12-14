# Contract: Rotas e UI da Spec 012

Rotas compatíveis com as rotas de Venda já integradas; declarar dentro do grupo autenticado.

| Método | Caminho proposto | Nome | Comportamento |
|---|---|---|---|
| GET | `/contas-receber` | `contas-receber.index` | Lista parcelas, 10 por página. |
| GET | `/contas-receber/relatorio` | `contas-receber.relatorio` | Filtros, totais e parcelas do período. |
| GET | `/contas-receber/{contaReceber}/baixa` | `contas-receber.baixa.form` | Exibe parcela e formulário de baixa. |
| PATCH | `/contas-receber/{contaReceber}/baixa` | `contas-receber.baixa` | Valida e grava primeira baixa integral. |

O formulário inicial do relatório não requer datas; ao gerar, envia `gerar=1`, `data_inicio` e `data_fim`, que devem ser datas válidas, com fim igual ou posterior ao início. O intervalo é inclusivo pela data da venda. Paginação mantém filtros e totais abrangem todas as páginas. Todas as rotas exigem autenticação; formulários Blade usam CSRF e PATCH. Declarar a rota estática do relatório antes da rota dinâmica de conta.
