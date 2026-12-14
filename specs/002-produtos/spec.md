# Feature Specification: Produtos

**Feature Branch**: `feature/002-produtos`

**Created**: 2026-11-30

**Status**: Clarificada

**Input**: User description: "Sprint 1 do Integrante 2 — Feature 002 — Produtos: CRUD de produtos com descrição, valor de compra, valor de venda, categoria (dependência da Spec 001), quantidade em estoque e upload de arquivo associado ao produto, com validação estrita, paginação de 10 registros e acesso autenticado."

## Clarifications

### Session 2026-11-30

- Q: Quais tipos e tamanho máximo de arquivo devem ser aceitos no upload de produto e o anexo é obrigatório? → A: O arquivo é opcional no cadastro e na edição; aceita imagens (JPG, JPEG, PNG, WEBP) e documentos PDF de até 2 MB, com possibilidade de manter, substituir ou remover o arquivo na edição.
- Q: Como o valor de venda se relaciona com a margem de lucro da categoria no cadastro de produtos? → A: O valor de compra e o valor de venda são ambos obrigatórios e estritamente positivos; a tela sugere automaticamente o valor de venda a partir da margem da categoria (`valor_compra × (1 + margem_lucro / 100)`), e qualquer alteração posterior na margem da categoria continua recalculando o preço de venda dos produtos vinculados conforme a Spec 001.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cadastrar produto (Priority: P1)

Como usuário autenticado, quero cadastrar um produto informando descrição, valor de compra, valor de venda, categoria, quantidade em estoque e, opcionalmente, um arquivo (imagem ou documento) para disponibilizar o catálogo de itens do sistema.

**Why this priority**: O cadastro de produtos é a base da funcionalidade e pré-requisito para compras, controle de estoque e vendas nas sprints seguintes.

**Independent Test**: Pode ser testado cadastrando um produto vinculado a uma categoria existente, com e sem arquivo anexado, e verificando que o registro aparece corretamente na consulta e que dados inválidos são rejeitados.

**Acceptance Scenarios**:

1. **Given** que existe ao menos uma categoria cadastrada e o usuário autenticado está no formulário de novo produto, **When** informa descrição, valor de compra positivo, valor de venda positivo, categoria válida, quantidade em estoque não negativa e envia um arquivo permitido (imagem ou PDF de até 2 MB), **Then** o sistema registra o produto, armazena o arquivo associado e exibe mensagem de sucesso.
2. **Given** que o usuário autenticado informa todos os campos obrigatórios válidos sem anexar arquivo, **When** confirma o cadastro, **Then** o sistema registra o produto sem anexo e exibe mensagem de sucesso.
3. **Given** que o formulário contém campos obrigatórios ausentes, valores monetários menores ou iguais a zero, quantidade em estoque negativa ou não inteira, categoria inexistente ou arquivo com formato/tamanho não permitido, **When** o usuário tenta salvar, **Then** o sistema não cria o registro nem grava arquivo órfão, exibe mensagens de erro claras por campo e preserva os demais valores informados para correção.
4. **Given** que não existem categorias cadastradas, **When** o usuário abre o formulário de novo produto, **Then** o sistema informa claramente que é necessário cadastrar uma categoria antes de criar produtos.

---

### User Story 2 - Consultar produtos e visualizar arquivo (Priority: P2)

Como usuário autenticado, quero consultar a listagem paginada de produtos e visualizar seus detalhes completos, incluindo o arquivo anexado, para acompanhar preços, categorias e saldos de estoque.

**Why this priority**: A consulta permite localizar produtos, conferir preços e estoque e acessar os anexos cadastrados.

**Independent Test**: Pode ser testado cadastrando onze produtos, conferindo a exibição de dez itens na primeira página e um na segunda, abrindo a página de detalhes de um produto com anexo e verificando o estado vazio quando não há produtos.

**Acceptance Scenarios**:

1. **Given** que existem mais de dez produtos cadastrados, **When** o usuário acessa a listagem de produtos, **Then** o sistema exibe no máximo dez produtos por página, com descrição, categoria, valor de compra, valor de venda, quantidade em estoque, indicação de arquivo e navegação para as páginas seguintes.
2. **Given** que não existem produtos cadastrados, **When** o usuário acessa a listagem, **Then** o sistema exibe um estado vazio claro sem erros.
3. **Given** que um produto está cadastrado com arquivo anexado, **When** o usuário acessa os detalhes do produto e abre o arquivo, **Then** o sistema apresenta todos os dados do produto, sua categoria e permite visualizar ou baixar o arquivo associado.
4. **Given** que um visitante não autenticado tenta acessar a listagem, o formulário, os detalhes ou o arquivo de um produto, **When** realiza a requisição, **Then** o sistema redireciona para a tela de autenticação e não expõe dados nem arquivos.

---

### User Story 3 - Alterar produto e gerenciar anexo (Priority: P3)

Como usuário autenticado, quero alterar os dados de um produto, sua categoria, seus valores, seu estoque e seu arquivo anexado para manter o cadastro sempre atualizado.

**Why this priority**: Correções de descrição, preço, estoque, categoria e substituição ou remoção do anexo são essenciais na manutenção diária do catálogo.

**Independent Test**: Pode ser testado editando um produto existente em três cenários: alterando dados mantendo o anexo atual, enviando um novo anexo que substitui o anterior e removendo o anexo existente; além de tentar salvar dados inválidos confirmando que nada foi alterado.

**Acceptance Scenarios**:

1. **Given** que um produto possui arquivo anexado, **When** o usuário altera descrição, valores, estoque ou categoria sem enviar novo arquivo e sem marcar remoção, **Then** o produto é atualizado e o arquivo anterior permanece preservado.
2. **Given** que um produto possui arquivo anexado, **When** o usuário envia um novo arquivo válido na edição, **Then** o produto passa a referenciar o novo arquivo e o arquivo anterior é removido do armazenamento.
3. **Given** que um produto possui arquivo anexado, **When** o usuário marca a opção para remover o arquivo atual e salva, **Then** o produto fica sem anexo e o arquivo anterior é removido do armazenamento.
4. **Given** que a edição contém dados inválidos ou arquivo inválido, **When** o usuário tenta salvar, **Then** o produto e o arquivo anterior permanecem intactos e os erros são exibidos com preservação dos campos preenchidos.

---

### User Story 4 - Excluir produto (Priority: P4)

Como usuário autenticado, quero excluir um produto que não deve mais permanecer no catálogo para manter o cadastro organizado.

**Why this priority**: A exclusão completa o ciclo de gerenciamento do produto após criação, consulta e edição.

**Independent Test**: Pode ser testado excluindo um produto com arquivo anexado e verificando que o registro e o arquivo desaparecem, enquanto sua categoria permanece cadastrada.

**Acceptance Scenarios**:

1. **Given** que um produto está cadastrado com arquivo anexado, **When** o usuário confirma sua exclusão, **Then** o produto deixa de aparecer nas consultas, o arquivo associado é removido do armazenamento e a categoria vinculada permanece intacta.
2. **Given** que uma categoria possui produtos vinculados, **When** o usuário altera a margem de lucro dessa categoria ou tenta excluí-la pelo cadastro de categorias, **Then** a alteração da margem atualiza o valor de venda de todos os produtos vinculados e a exclusão da categoria é bloqueada enquanto houver produtos associados.

### Edge Cases

- Valores de compra ou venda iguais a zero, negativos ou com mais de duas casas decimais devem ser rejeitados.
- Quantidade em estoque deve aceitar zero (`0`) e rejeitar números negativos ou decimais.
- Seleção de uma categoria inexistente ou removida deve ser rejeitada na validação.
- Envio de arquivo com tipo não permitido (ex.: executável, texto) ou acima de 2 MB deve ser rejeitado sem salvar alterações no produto nem deixar arquivos residuais.
- Caso um arquivo antigo já não exista fisicamente no armazenamento durante uma substituição ou exclusão, a operação deve concluir sem erro para o usuário.
- Quando houver falha ao salvar os dados após o envio de um arquivo, o novo arquivo não deve ficar órfão no armazenamento.
- A alteração da margem de uma categoria deve recalcular o `valor_venda` de todos os produtos daquela categoria com precisão de centavos, sem alterar produtos de outras categorias.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE permitir a usuários autenticados cadastrar, consultar, visualizar, alterar e excluir produtos contendo descrição, valor de compra, valor de venda, categoria, quantidade em estoque e arquivo anexado opcional.
- **FR-002**: O sistema DEVE validar obrigatoriamente que a descrição é texto preenchido de até 255 caracteres, o valor de compra é valor monetário estritamente positivo com até duas casas decimais, o valor de venda é valor monetário estritamente positivo com até duas casas decimais, a categoria existe no cadastro de categorias e a quantidade em estoque é número inteiro maior ou igual a zero.
- **FR-003**: O sistema DEVE auxiliar o preenchimento do valor de venda conforme a margem de lucro da categoria selecionada (`valor_compra × (1 + margem_lucro / 100)`, arredondado ao centavo), preservando a compatibilidade total com o recálculo automático de preços quando a margem da categoria for alterada.
- **FR-004**: O sistema DEVE aceitar upload opcional de imagem nos formatos JPG, JPEG, PNG ou WEBP com tamanho máximo de 2 MB, rejeitando qualquer arquivo fora dessas restrições com mensagem clara e exibindo pré-visualização da imagem.
- **FR-005**: Quando houver erro de validação no cadastro ou na alteração, o sistema DEVE apresentar mensagens claras próximas aos campos, preservar os dados preenchidos e não persistir alterações parciais nem arquivos órfãos.
- **FR-006**: O sistema DEVE listar os produtos com paginação de no máximo dez registros por página, exibindo descrição, categoria, valor de compra, valor de venda, quantidade em estoque e indicação do arquivo anexado, além de apresentar estado vazio claro quando não houver produtos.
- **FR-007**: O sistema DEVE permitir visualizar os detalhes completos de um produto e acessar o arquivo anexado de forma autenticada, exibindo pré-visualização para imagens e link de visualização/download para imagens e PDFs.
- **FR-008**: Na edição de um produto, o sistema DEVE preservar o arquivo atual se nenhum novo arquivo for enviado, substituir e remover o arquivo anterior quando um novo arquivo válido for enviado e remover o arquivo existente quando o usuário marcar a remoção do anexo.
- **FR-009**: O sistema DEVE exigir confirmação explícita antes de excluir um produto e, ao confirmar, remover o registro e o arquivo anexado associado sem afetar a categoria vinculada.
- **FR-010**: O vínculo entre produto e categoria DEVE manter integridade referencial impedindo exclusão de categoria com produtos vinculados e permitindo que a alteração da margem da categoria atualize o valor de venda de todos os seus produtos.
- **FR-011**: O sistema DEVE apresentar mensagens claras de sucesso e erro para todas as operações de gerenciamento de produtos.
- **FR-012**: Todas as operações de produtos e o acesso aos arquivos anexados DEVEM exigir usuário autenticado, reutilizando a autenticação já existente no projeto.
- **FR-013**: O escopo desta feature DEVE permanecer restrito ao gerenciamento de produtos e seu anexo, sem implementar compras, atualização automática de custo pós-compra (Spec 006), movimentação de entrada em estoque (Spec 008), vendas ou clientes.

### Key Entities *(include if feature involves data)*

- **Produto**: Item comercializado e controlado em estoque, identificado por descrição, valor de compra, valor de venda, quantidade em estoque, referência obrigatória a uma categoria e referência opcional a um arquivo anexado.
- **Categoria** *(entidade dependente da Spec 001)*: Agrupamento de produtos com descrição e margem de lucro percentual; possui zero ou muitos produtos e não pode ser excluída enquanto houver produtos vinculados.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Um usuário autenticado consegue cadastrar um produto válido (com ou sem arquivo) em menos de dois minutos.
- **SC-002**: 100% dos envios com campos obrigatórios ausentes, valores monetários menores ou iguais a zero, estoque negativo/decimal, categoria inexistente ou arquivo inválido são rejeitados sem persistência parcial nem arquivos residuais.
- **SC-003**: A listagem exibe no máximo dez produtos por página e permite acessar 100% dos registros cadastrados por paginação.
- **SC-004**: Em 100% das edições com substituição ou remoção de anexo e exclusões de produto, nenhum arquivo antigo permanece órfão no armazenamento.
- **SC-005**: 100% das rotas e acessos a arquivos de produto redirecionam usuários não autenticados para autenticação.
- **SC-006**: Ao alterar a margem de uma categoria existente com produtos cadastrados, 100% dos produtos da categoria têm o preço de venda atualizado com precisão de centavos, e a exclusão da categoria com produtos é bloqueada em 100% das tentativas.

## Assumptions

- O módulo de autenticação (Spec 009) e o módulo de categorias (Spec 001) já estão integrados na branch `development` e servem de base para esta feature.
- Não há exigência do professor de unicidade para a descrição do produto; portanto, descrições repetidas não são bloqueadas artificialmente.
- O upload de arquivo é opcional para não travar o cadastro operacional de produtos sem imagem ou ficha técnica, atendendo plenamente ao requisito transversal de possuir upload de arquivo em ao menos um cadastro.
- A atualização automática de `valor_compra` e de `quantidade_estoque` decorrente de compras será tratada nas Specs 005, 006 e 008; na Spec 002, esses valores são gerenciados diretamente pelo CRUD de produtos.
