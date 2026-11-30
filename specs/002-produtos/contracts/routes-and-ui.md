# Contract: Rotas e Interface de Produtos

Todas as rotas exigem autenticação por meio do middleware `auth` já existente no projeto.

| Método | Caminho | Nome | Resultado |
|---|---|---|---|
| GET | `/produtos` | `produtos.index` | listagem de produtos paginada de 10 em 10 registros (`with('categoria')`) |
| GET | `/produtos/novo` | `produtos.create` | formulário de cadastro de novo produto com seleção de categorias |
| POST | `/produtos` | `produtos.store` | valida entrada/arquivo, grava produto e redireciona para `produtos.index` |
| GET | `/produtos/{produto}` | `produtos.show` | página de detalhes do produto, categoria e visualização/download do anexo |
| GET | `/produtos/{produto}/editar` | `produtos.edit` | formulário preenchido para edição do produto e gestão do anexo |
| PUT | `/produtos/{produto}` | `produtos.update` | valida entrada/arquivo, atualiza produto/anexo e redireciona para `produtos.index` |
| DELETE | `/produtos/{produto}` | `produtos.destroy` | exclui produto e remove arquivo associado, redirecionando para `produtos.index` |
| GET | `/produtos/{produto}/arquivo` | `produtos.arquivo` | entrega autenticada do arquivo anexado (ou `404` se inexistente) |

## Contrato do formulário (`enctype="multipart/form-data"`)

```text
descricao            (text, obrigatório, max 255)
categoria_id         (select de categorias ordenadas por descrição, obrigatório)
valor_compra         (number, step 0.01, min 0.01, obrigatório)
valor_venda          (number, step 0.01, min 0.01, obrigatório; sugestão automática pela margem da categoria)
quantidade_estoque   (number, step 1, min 0, obrigatório)
arquivo              (file, opcional, accept=".jpg,.jpeg,.png,.webp,.pdf", máx. 2 MB)
remover_arquivo      (checkbox booleano exibido apenas na edição quando o produto já possui anexo)
```

## Contrato de interface e feedback

- **Navegação**: link `Produtos` adicionado ao menu principal autenticado em `resources/views/template.blade.php`.
- **Listagem (`produtos.index`)**:
  - Exibe colunas: `Descrição`, `Categoria`, `Valor de compra`, `Valor de venda`, `Estoque`, `Arquivo` e `Ações` (`Visualizar`, `Editar`, `Excluir`).
  - Formata valores monetários no padrão brasileiro (`R$ 100,00`).
  - Exibe miniatura ou link para o arquivo quando anexado, ou traço/texto `Sem arquivo` quando ausente.
  - Exibe estado vazio claro (`Nenhum produto cadastrado.`) quando não houver registros.
  - Paginação Bootstrap 5 limitada a 10 registros por página.
  - Exclusão protegida por formulário `POST` + `@method('DELETE')` + `@csrf` e confirmação explícita no navegador.
- **Formulário (`produtos.create` e `produtos.edit`)**:
  - Exibe alerta informativo com link para `categorias.create` quando não houver categorias cadastradas.
  - Exibe mensagens de erro inline por campo (`is-invalid` + `invalid-feedback`) e preserva valores enviados (`old(...)`).
  - Calcula e exibe sugestão de `valor_venda` a partir de `valor_compra` e da margem da categoria selecionada (`data-margem`), com botão auxiliar para aplicar/recalcular sem bloquear edição manual.
  - Na edição com anexo existente, exibe pré-visualização (para imagens) ou link de acesso (para PDF) e checkbox `Remover arquivo atual`.
- **Detalhes (`produtos.show`)**:
  - Exibe todos os dados do produto, nome e margem da categoria, pré-visualização de imagem (quando JPG/JPEG/PNG/WEBP) e link para abrir/baixar o anexo via `route('produtos.arquivo', $produto)`.
- **Mensagens flash**:
  - Cadastro: `Produto cadastrado com sucesso.`
  - Atualização: `Produto atualizado com sucesso.`
  - Exclusão: `Produto excluído com sucesso.`
