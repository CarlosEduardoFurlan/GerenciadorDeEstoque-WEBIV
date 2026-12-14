# Feature Specification: Clientes

**Feature Branch**: `feature/010-clientes`

**Created**: 2026-12-12

**Status**: Clarificada

**Input**: User description: "Sprint 3 — Feature 010: Clientes — gerenciamento completo (CRUD) de clientes contendo nome, documento, e-mail, endereço e telefone, com validação dos dados, listagem paginada de 10 registros por página e estrutura preparada para integração futura com as Features 011 (Vendas e E-mail) e 012 (Contas a Receber), sem antecipar suas implementações."

## Clarifications

### Session 2026-12-12

- **Q1 (Obrigatoriedade e formato dos campos)**: Todos os cinco campos (`nome`, `documento`, `email`, `endereco` e `telefone`) são obrigatórios. `email` deve possuir validação de formato padrão; `documento` e `telefone` aceitam texto livre com limite de 30 caracteres, sem validação algorítmica de CPF/CNPJ.
- **Q2 (Unicidade de `documento` e `email`)**: Não exigir unicidade em `documento` nem em `email`, e não criar restrições ou índices únicos para esses campos, mantendo consistência com as Features 001–004.
- **Q3 (Exclusão frente a vínculos futuros das Specs 011 e 012)**: Exigir confirmação explícita antes da exclusão e incluir proteção defensiva verificando vínculos nas tabelas futuras de vendas (`venda`) e contas a receber (`conta_receber`) somente quando essas tabelas existirem, bloqueando a exclusão com mensagem amigável quando houver registros relacionados. Não antecipar migrations, entidades ou estruturas das Features 011 e 012; os nomes definitivos de tabelas e colunas serão confirmados nas respectivas especificações antes da integração.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cadastrar cliente (Priority: P1)

Como usuário autenticado, quero cadastrar um cliente informando nome, documento, e-mail, endereço e telefone para disponibilizar a base de clientes que será utilizada no módulo de vendas e contas a receber.

**Why this priority**: O cadastro é a base da funcionalidade e pré-requisito para a consulta, a manutenção e as futuras operações de vendas (Spec 011) e contas a receber (Spec 012).

**Independent Test**: Pode ser testado preenchendo os cinco campos obrigatórios de um novo cliente no formulário de cadastro, confirmando o envio e verificando que o registro aparece na listagem, além de validar a rejeição de envios inválidos com mensagens claras em português e preservação dos campos preenchidos.

**Acceptance Scenarios**:

1. **Given** que o usuário autenticado acessa o formulário de novo cliente, **When** informa valores válidos para `nome`, `documento`, `email`, `endereco` e `telefone` e confirma o cadastro, **Then** o sistema persiste o cliente com identificador único, redireciona para a listagem e exibe mensagem de sucesso.
2. **Given** que o formulário contém algum campo obrigatório ausente, `email` malformado ou campo excedendo o limite de caracteres permitido (`nome`/`email`/`endereco` até 255; `documento`/`telefone` até 30), **When** o usuário tenta salvar, **Then** o sistema não cria o registro, exibe mensagens de erro claras em português associadas a cada campo inválido e preserva os valores informados para correção.
3. **Given** que já existe um cliente cadastrado com determinado `documento` ou `email`, **When** o usuário autenticado cadastra outro cliente válido com o mesmo `documento` ou `email`, **Then** o cadastro é aceito normalmente sem bloqueio artificial de unicidade.

---

### User Story 2 - Consultar clientes (Priority: P2)

Como usuário autenticado, quero consultar a listagem paginada de clientes e visualizar os dados cadastrais completos de um cliente para localizar contatos e conferir informações antes de realizar operações comerciais.

**Why this priority**: Permite localizar, conferir e navegar pela base de clientes de forma organizada, respeitando o padrão transversal de paginação de 10 registros por página.

**Independent Test**: Pode ser testado acessando a listagem sem registros (estado vazio), cadastrando 11 clientes para verificar 10 registros na primeira página e 1 na segunda (ordenados por nome), visualizando os detalhes de um cliente e confirmando o redirecionamento de visitantes não autenticados para o login.

**Acceptance Scenarios**:

1. **Given** que existem mais de dez clientes cadastrados, **When** o usuário autenticado acessa a listagem de clientes, **Then** o sistema exibe no máximo dez clientes por página ordenados alfabeticamente por `nome`, apresenta resumo da contagem em português e disponibiliza navegação para as demais páginas.
2. **Given** que não existem clientes cadastrados, **When** o usuário autenticado acessa a listagem, **Then** o sistema exibe um estado vazio claro sem erros e oferece ação para cadastrar o primeiro cliente.
3. **Given** que um cliente está cadastrado, **When** o usuário autenticado solicita a visualização de seus detalhes, **Then** o sistema apresenta identificador, nome, documento, e-mail, endereço e telefone.
4. **Given** que um visitante não autenticado tenta acessar qualquer operação de clientes, **When** realiza a requisição, **Then** o sistema redireciona para a tela de autenticação sem expor dados.

---

### User Story 3 - Alterar cliente (Priority: P3)

Como usuário autenticado, quero alterar os dados cadastrais de um cliente existente para corrigir erros de digitação e manter informações de contato e e-mail sempre atualizadas.

**Why this priority**: Manter dados corretos — especialmente o e-mail que será utilizado para envio de comprovantes de venda na Spec 011 — evita retrabalho e falhas operacionais.

**Independent Test**: Pode ser testado abrindo o formulário de edição preenchido com os dados de um cliente existente, salvando alterações válidas e confirmando a atualização sem duplicidade, além de tentar salvar alterações inválidas confirmando que os dados anteriores permanecem intactos.

**Acceptance Scenarios**:

1. **Given** que um cliente está cadastrado, **When** o usuário autenticado abre a edição, altera um ou mais campos com valores válidos e salva, **Then** o registro existente é atualizado sem criar duplicidade e uma mensagem de sucesso é exibida na listagem.
2. **Given** que a alteração contém campos obrigatórios vazios, e-mail inválido ou excesso de caracteres, **When** o usuário tenta salvar, **Then** o registro anterior permanece intacto, os erros de validação são exibidos em português e os valores informados no formulário são preservados para correção.

---

### User Story 4 - Excluir cliente (Priority: P4)

Como usuário autenticado, quero excluir um cliente que não possua vínculos impeditivos para manter a base organizada, impedindo remoção quando houver vendas ou contas a receber relacionadas no futuro.

**Why this priority**: Completa o ciclo de gerenciamento (CRUD) do cadastro de clientes após criação, consulta e alteração, mantendo integridade referencial para as Specs 011 e 012.

**Independent Test**: Pode ser testado excluindo um cliente sem vínculos após confirmação explícita, verificando retorno de recurso não encontrado para ID inexistente e validando o bloqueio da exclusão quando houver registros vinculados simulados em vendas ou contas a receber.

**Acceptance Scenarios**:

1. **Given** que um cliente sem vínculos está cadastrado, **When** o usuário autenticado confirma sua exclusão, **Then** o cliente é removido do sistema e uma mensagem de sucesso é exibida na listagem.
2. **Given** que existem registros vinculados ao cliente nas estruturas futuras de vendas ou contas a receber, **When** o usuário autenticado tenta excluí-lo, **Then** a exclusão é recusada, o cliente permanece intacto e uma mensagem clara de erro é exibida ao usuário.
3. **Given** que o usuário tenta visualizar, editar ou excluir um identificador de cliente inexistente, **When** realiza a operação, **Then** o sistema retorna erro apropriado de recurso não encontrado sem falha inesperada.

### Edge Cases

- Envio de formulário com qualquer um dos cinco campos obrigatórios vazio ou apenas espaços em branco deve ser rejeitado com mensagens claras em português.
- E-mail malformado (sem `@` ou domínio inválido) deve ser rejeitado antes da persistência.
- Campos acima dos limites definidos (`nome`, `email` e `endereco` acima de 255 caracteres; `documento` e `telefone` acima de 30 caracteres) devem ser rejeitados.
- `documento` e `telefone` com ou sem pontuação (CPF, CNPJ, RG ou formatos variados de telefone) devem ser aceitos desde que preenchidos e dentro do limite de 30 caracteres.
- Dois clientes com o mesmo `documento` ou mesmo `email` devem ser aceitos normalmente sem erro de duplicidade.
- Listagem sem registros deve exibir estado vazio informativo sem quebrar a paginação.
- Listagem com 11 ou mais registros deve exibir exatamente 10 por página mantendo ordenação consistente por `nome` (e desempate por `id`).
- Tentativa de exclusão de cliente quando as estruturas futuras de vendas ou contas a receber ainda não existem deve funcionar normalmente sem erro; quando existirem e possuírem vínculos para o cliente, deve recusar a exclusão com mensagem clara.
- Tentativa de acesso sem autenticação a qualquer rota de leitura ou escrita deve redirecionar para autenticação.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE permitir a usuários autenticados cadastrar, listar, visualizar, alterar e excluir clientes contendo os atributos `id`, `nome`, `documento`, `email`, `endereco` e `telefone`.
- **FR-002**: O sistema DEVE exigir preenchimento obrigatório de todos os cinco campos (`nome`, `documento`, `email`, `endereco` e `telefone`), validando formato de texto de até 255 caracteres para `nome`, `email` e `endereco`, e texto livre de até 30 caracteres para `documento` e `telefone` (sem validação algorítmica de CPF/CNPJ).
- **FR-003**: O sistema NÃO DEVE impor restrição de unicidade nos campos `documento` ou `email`, permitindo valores repetidos quando necessário.
- **FR-004**: O sistema DEVE validar que o campo `email` possui formato padrão de endereço de e-mail válido, preparando o cadastro para o envio de e-mail ao cliente nas vendas da Spec 011.
- **FR-005**: Quando houver falha de validação no cadastro ou na alteração, o sistema DEVE impedir a persistência, apresentar mensagens de erro claras em português próximas aos respectivos campos e preservar os valores preenchidos pelo usuário.
- **FR-006**: O sistema DEVE listar os clientes com paginação fixa de no máximo dez registros por página, ordenados alfabeticamente por `nome`, exibindo estado vazio claro quando não houver registros e resumo de contagem em português.
- **FR-007**: O sistema DEVE permitir visualizar todos os dados cadastrais de um cliente específico e exibir mensagens claras de sucesso e erro após operações de escrita.
- **FR-008**: O sistema DEVE exigir confirmação explícita antes de excluir um cliente e realizar verificação defensiva de vínculos nas estruturas futuras de vendas (`venda`) e contas a receber (`conta_receber`) somente quando existirem, bloqueando a exclusão e exibindo mensagem amigável caso existam registros associados.
- **FR-009**: Todas as operações de gerenciamento de clientes DEVEM exigir autenticação prévia, reutilizando o mecanismo de autenticação já disponível no projeto (Spec 009).
- **FR-010**: O escopo desta feature DEVE permanecer estritamente restrito ao gerenciamento de clientes, preparando o contrato da entidade (`cliente`) para futuras referências das Specs 011 (Vendas e E-mail) e 012 (Contas a Receber), sem antecipar migrations, entidades ou regras de vendas, e-mails ou contas a receber.

### Non-Functional Requirements

- **NFR-001**: Todas as regras de validação e controle de acesso DEVEM ser aplicadas no backend, independentemente de validações na interface.
- **NFR-002**: As interfaces de listagem, visualização e formulário DEVEM seguir o padrão visual, de acessibilidade básica e de mensagens em português já adotado pelo sistema.
- **NFR-003**: Os identificadores de domínio, persistência e mensagens DEVEM permanecer em português conforme a governança do projeto.

### Key Entities *(include if feature involves data)*

- **Cliente**: Pessoa física ou jurídica atendida no processo de vendas, identificada por `id`, `nome`, `documento`, `email`, `endereco` e `telefone`. Futuramente será referenciada por `Venda` (Spec 011) e `ContaReceber` (Spec 012), cujos nomes definitivos de tabelas e colunas serão confirmados nas respectivas especificações antes da integração.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Um usuário autenticado consegue cadastrar ou editar um cliente válido em menos de um minuto.
- **SC-002**: 100% das submissões com campos obrigatórios vazios, e-mail malformado ou excesso de caracteres são rejeitadas antes da persistência, exibindo mensagens claras em português e preservando os valores preenchidos.
- **SC-003**: A listagem exibe no máximo dez clientes por página em ordem alfabética por `nome` e permite acessar 100% dos registros cadastrados por paginação.
- **SC-004**: 100% das rotas de clientes redirecionam visitantes não autenticados para a tela de autenticação.
- **SC-005**: Clientes sem vínculos são excluídos com sucesso, enquanto clientes vinculados a registros futuros de venda ou conta a receber têm sua exclusão bloqueada em 100% das tentativas sem remoção parcial.
- **SC-006**: 100% dos testes existentes dos módulos anteriores permanecem aprovados sem regressões após a integração da Spec 010.

## Assumptions

- O módulo de autenticação (Spec 009) já está integrado na branch `development` e protege todas as áreas do sistema.
- As futuras Specs `011-vendas` e `012-contas-receber` ainda não existem na base atual; quando forem especificadas e integradas, confirmarão os nomes definitivos de tabelas (`venda`, `conta_receber`) e chave estrangeira (`cliente_id`).
- O requisito transversal de upload de arquivo já foi atendido pela Spec `002-produtos`, não sendo exigido upload no cadastro de clientes.
