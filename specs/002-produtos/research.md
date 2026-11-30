# Research & Architectural Decisions: Produtos

## 1. Contrato de tabela e colunas com a Spec 001 (Categorias)

- **Decision**: Nomear a tabela como `produto` (singular, português, `snake_case`) com chave estrangeira `categoria_id` apontando para `categoria.id` com `restrictOnDelete()` e índice explícito, e colunas monetárias `valor_compra` e `valor_venda` como `decimal(12, 2)`.
- **Rationale**: `app/Services/AtualizarMargemCategoria.php` e `app/Http/Controllers/CategoriaController.php` (da Spec 001) já consultam e atualizam diretamente `DB::table('produto')` usando exatamente `categoria_id`, `valor_compra` e `valor_venda`. Adotar exatamente esse contrato ativa automaticamente o recálculo de preços por margem e o bloqueio de exclusão de categoria com produtos sem alterar o comportamento da Spec 001.
- **Alternatives considered**: Nomear a tabela `produtos` no plural — rejeitada por violar a convenção de singular das tabelas existentes (`categoria`, `fornecedor`, `forma_pagamento`) e quebrar a integração já pronta na Spec 001.

## 2. Valores monetários e relação com a margem da categoria

- **Decision**: Persistir `valor_compra` e `valor_venda` como `decimal(12, 2)` com cast `decimal:2` no model `Produto`. Validar ambos no `ProdutoRequest` como obrigatórios, numéricos, estritamente positivos (`gt:0`), até `9999999999.99` e no máximo duas casas decimais (`decimal:0,2`). Reutilizar `AtualizarMargemCategoria::calcularPreco()` no helper `Produto::calcularValorVendaPorMargem()` e oferecer sugestão automática de `valor_venda` na interface Blade com JavaScript progressivo baseado no atributo `data-margem` das opções de categoria.
- **Rationale**: Atende simultaneamente à Constitution (proibição de `FLOAT` para dinheiro), à exigência de `valor_compra` e `valor_venda` obrigatórios positivos no formulário e ao requisito de alinhamento com a margem da categoria. Quando a margem da categoria for alterada posteriormente, a Spec 001 recalcula automaticamente o `valor_venda` em centavos inteiros.
- **Alternatives considered**: Calcular `valor_venda` apenas no backend ignorando o campo enviado — rejeitada porque o formulário define `valor_venda` como campo obrigatório validado, permitindo conferência explícita e edição controlada pelo usuário.

## 3. Armazenamento e entrega do upload de arquivo

- **Decision**: Armazenar o caminho relativo do arquivo na coluna `arquivo` (`string(255)->nullable()`) utilizando o disco `public` do Laravel (`$request->file('arquivo')->store('produtos', 'public')`), aceitando arquivos `jpg`, `jpeg`, `png`, `webp` e `pdf` de até 2 MB (`max:2048`). Servir o arquivo por meio da rota autenticada `GET /produtos/{produto}/arquivo` (`produtos.arquivo`) usando `Storage::disk('public')->response($produto->arquivo)`.
- **Rationale**:
  1. Utiliza o `Storage` nativo do Laravel no disco `public`, compatível com `Storage::fake('public')` nos testes e com `php artisan storage:link` quando desejado.
  2. Servir o arquivo pela rota autenticada evita depender obrigatoriamente de symlink no Windows e garante que arquivos de produtos não sejam expostos a visitantes não autenticados (Constitution III).
  3. Permite pré-visualização de imagens (`<img>`) e abertura/download de PDFs diretamente na interface Blade.
- **Alternatives considered**: Expor apenas `asset('storage/...')` — rejeitada como único mecanismo porque falha se o ambiente local não tiver executado `storage:link` e não aplica o middleware `auth`.

## 4. Ciclo de vida seguro de arquivos (consistência banco + Storage)

- **Decision**:
  - **Criação**: salvar o arquivo no disco `public` antes da persistência; em caso de exceção ao gravar no banco, remover o arquivo recém-armazenado no bloco `catch` para evitar órfãos.
  - **Atualização**:
    - se um novo arquivo for enviado, armazenar o novo arquivo, atualizar o registro e, após o sucesso da transação, excluir o arquivo anterior se existir; em caso de falha ao salvar, excluir o novo arquivo;
    - se `remover_arquivo` estiver marcado (e nenhum novo arquivo for enviado), definir `arquivo = null` e excluir o arquivo anterior após o sucesso;
    - caso contrário, preservar o `arquivo` atual inalterado.
  - **Exclusão**: capturar o caminho de `arquivo`, excluir o registro em transação e remover o arquivo físico do disco `public` após a confirmação (ignorando silenciosamente caso já não exista).
- **Rationale**: Garante que banco de dados e sistema de arquivos permaneçam consistentes em todos os cenários de sucesso ou erro.
- **Alternatives considered**: Excluir o arquivo antigo antes de salvar a alteração no banco — rejeitada porque uma falha de persistência causaria perda irreversível do anexo original.

## 5. Compatibilidade dos testes da Spec 001 após criação da tabela `produto`

- **Decision**: Atualizar `tests/Feature/CategoriaTest.php` para usar a tabela `produto` criada pela migration oficial da Spec 002 (evitando colisão do stub temporário `Schema::create('produto')` e preenchendo as colunas obrigatórias `descricao` e `quantidade_estoque`), sem modificar nenhum arquivo em `specs/001-categorias/`.
- **Rationale**: A própria documentação da Spec 001 (`specs/001-categorias/research.md`) registra que o stub da tabela `produto` era temporário até a chegada da Spec 002 e que a integração real deveria ser conferida no PR da 002.
- **Alternatives considered**: Deixar colunas obrigatórias como `nullable` apenas para o stub antigo — rejeitada por degradar a integridade do banco de dados.
