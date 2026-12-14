# Quickstart: Validação da Spec 002 — Produtos

## Pré-requisitos

- PHP 8.3 ou superior com extensão `pdo_sqlite` habilitada;
- dependências instaladas (`composer install`);
- arquivo `.env` configurado para SQLite (`DB_CONNECTION=sqlite`);
- banco SQLite criado e migrado;
- usuário autenticado (via Laravel Breeze / Spec 009).

## Preparação e testes automatizados

```powershell
php artisan migrate
php artisan test --filter=ProdutoTest
php artisan test --filter=CategoriaTest
php artisan test
```

Todos os testes focados (`ProdutoTest` Feature e Unit, `CategoriaTest`) e a suíte completa devem passar sem falhas nem regressões.

## Cenário 1 — Cadastro válido com upload de arquivo

1. Autenticar-se e criar uma categoria (ex.: `Bebidas`, margem `30,00%`).
2. Abrir `/produtos/novo`.
3. Informar descrição `Café Especial`, selecionar `Bebidas`, informar `valor_compra` `100.00` (conferir sugestão automática de `130.00` em `valor_venda`), informar `quantidade_estoque` `15` e selecionar uma imagem `.png` ou `.jpg` (ou `.pdf`) de até 2 MB.
4. Salvar.

**Esperado**: redirecionamento para `/produtos` com mensagem `Produto cadastrado com sucesso.`; produto visível na listagem com valores formatados e indicação de anexo.

## Cenário 2 — Validação estrita de campos e arquivo

1. Abrir `/produtos/novo`.
2. Tentar enviar o formulário com descrição vazia, `valor_compra` `0`, `valor_venda` `-10`, `quantidade_estoque` `-1`, categoria inexistente e um arquivo `.txt` ou maior que 2 MB.

**Esperado**: redirecionamento de volta ao formulário com erros claros por campo, preservação dos valores preenchidos, nenhum registro salvo no banco e nenhum arquivo gravado no `storage/app/public/produtos`.

## Cenário 3 — Listagem paginada (10 por página) e estado vazio

1. Com a tabela vazia, acessar `/produtos` e confirmar a mensagem `Nenhum produto cadastrado.`.
2. Cadastrar 11 produtos válidos.
3. Acessar `/produtos` e depois `/produtos?page=2`.

**Esperado**: exatamente 10 registros na primeira página e o 11º registro acessível na segunda página.

## Cenário 4 — Visualização de detalhes e acesso autenticado ao anexo

1. Abrir os detalhes de um produto com arquivo (`/produtos/{produto}`).
2. Conferir descrição, categoria, valores, estoque e pré-visualização/link do anexo.
3. Abrir `/produtos/{produto}/arquivo` autenticado.
4. Encerrar a sessão e tentar acessar `/produtos` e `/produtos/{produto}/arquivo`.

**Esperado**: usuário autenticado visualiza os dados e o arquivo; visitante não autenticado é redirecionado para `/login` em ambas as rotas.

## Cenário 5 — Edição e ciclo de vida do arquivo (manter, substituir e remover)

1. Editar a descrição e o estoque de um produto com anexo sem enviar novo arquivo: confirmar que o anexo anterior é mantido.
2. Editar enviando um novo arquivo válido: confirmar que o novo arquivo substitui o anterior e que o arquivo antigo foi removido do armazenamento.
3. Editar marcando `Remover arquivo atual`: confirmar que o produto fica sem anexo e o arquivo antigo foi removido do armazenamento.

## Cenário 6 — Exclusão do produto e limpeza de arquivo

1. Excluir um produto que possui arquivo anexado confirmando o diálogo.

**Esperado**: produto removido da listagem, arquivo removido do armazenamento e categoria vinculada mantida no cadastro.

## Cenário 7 — Integração real com a Spec 001 (Categorias)

1. Criar categoria com margem `10,00%` e produto vinculado com `valor_compra` `100.00` e `valor_venda` `110.00`.
2. Alterar a margem da categoria para `30,00%` em `/categorias`.
3. Tentar excluir essa categoria enquanto o produto estiver vinculado.

**Esperado**: `valor_venda` do produto é recalculado automaticamente para `130,00` e a exclusão da categoria é bloqueada com mensagem de erro.
