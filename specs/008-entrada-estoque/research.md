# Research: Entrada no Estoque após Compra

## Decisão 1 — Responsabilidade única da entrada

- **Decision**: A lógica de acréscimo pertence a um serviço de domínio da Spec 008 e deve ser chamada uma vez pelo fluxo de registro da compra.
- **Rationale**: Evita duplicar atualização em Controllers e respeita a divisão das Specs 005 e 008.
- **Alternatives considered**: Duplicar incrementos em cada Controller cria risco de divergência; mover todo o registro de compra para a Spec 008 invade a responsabilidade do Integrante 1.

## Decisão 2 — Escopo de atualização

- **Decision**: Aplicar a entrada somente ao criar uma compra; o grupo não definiu comportamento para editar ou excluir compras existentes.
- **Rationale**: Foi a resposta fornecida na clarificação; não se deve criar reversões ou ajustes sem regra aprovada.
- **Alternatives considered**: Ajuste por diferença e reversão na exclusão exigem regra de ciclo de vida ainda inexistente.

## Decisão 3 — Produto repetido em várias linhas

- **Decision**: Preservar a regra integrada da Spec 005: cada produto pode aparecer uma única vez por compra; entrada usa a quantidade desse item.
- **Rationale**: O usuário escolheu manter a restrição da Spec 005 após confirmar o conflito entre a clarificação inicial e a validação/índice únicos já integrados.
- **Alternatives considered**: Permitir e somar itens repetidos exigiria alterar a validação, o schema e o contrato financeiro da Spec 005, fora do escopo da Spec 008.

## Decisão 4 — Precisão e tipo das quantidades

- **Decision**: Usar quantidade inteira; Produto persiste estoque em `unsignedInteger` e ItemCompra persiste quantidade inteira positiva.
- **Rationale**: Confirmado nos artefatos integrados das Specs 002 e 005.
- **Alternatives considered**: Quantidade fracionária não é aceita pelos Models e requests existentes.

## Decisão 5 — Atomicidade e coordenação

- **Decision**: A entrada participa da transação de `RegistrarCompraService::executar()`, sem abrir transação própria.
- **Rationale**: A Constitution exige evitar persistência parcial de compra, estoque e financeiro.
- **Alternatives considered**: Abrir uma transação isolada dentro do serviço sem envolver o registro da compra pode confirmar estoque sem compra ou vice-versa.

## Dependências verificadas em 2026-12-07

- Specs 002, 005, 006 e 007 e seus Models/Services estão integrados em `development` e na branch `feature/008-entrada-estoque`.
- Produto e ItemCompra usam quantidades inteiras; a compra rejeita produtos repetidos e a tabela possui chave única composta.
- `RegistrarCompraService::executar()` coordena compra, atualização de custo e contas a pagar dentro de uma transação; a entrada será extraída do incremento inline existente para o serviço desta Spec.

