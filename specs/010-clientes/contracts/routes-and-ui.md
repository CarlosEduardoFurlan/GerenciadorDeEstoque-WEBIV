# Contract: Rotas e Interface de Clientes

Todas as rotas exigem autenticação por meio do middleware `auth` já existente no projeto (Spec 009).

| Método | Caminho | Nome | Resultado |
|---|---|---|---|
| GET | `/clientes` | `clientes.index` | listagem paginada de 10 em 10 ordenada por `nome` e `id` |
| GET | `/clientes/novo` | `clientes.create` | formulário de cadastro de novo cliente |
| POST | `/clientes` | `clientes.store` | valida via `ClienteRequest`, persiste cliente e redireciona para `clientes.index` |
| GET | `/clientes/{cliente}` | `clientes.show` | página de detalhes completos do cliente (`404` se inexistente) |
| GET | `/clientes/{cliente}/editar` | `clientes.edit` | formulário preenchido para edição do cliente (`404` se inexistente) |
| PUT | `/clientes/{cliente}` | `clientes.update` | valida via `ClienteRequest`, atualiza cliente e redireciona para `clientes.index` |
| DELETE | `/clientes/{cliente}` | `clientes.destroy` | verifica vínculos defensivos (`venda`/`conta_receber`) em transação, exclui ou bloqueia e redireciona para `clientes.index` |

## Contrato do formulário

```text
nome       (text, obrigatório, maxlength 255)
documento  (text, obrigatório, maxlength 30)
email      (email, obrigatório, maxlength 255)
endereco   (text, obrigatório, maxlength 255)
telefone   (text, obrigatório, maxlength 30)
```

## Contrato de interface e feedback

- **Navegação**: link `Clientes` adicionado ao menu principal autenticado em `resources/views/template.blade.php` protegido com `@if (Route::has('clientes.index'))`.
- **Listagem (`clientes.index`)**:
  - Colunas: `ID`, `Nome`, `Documento`, `E-mail`, `Telefone`, `Ações` (`Visualizar`, `Editar`, `Excluir`).
  - Estado vazio claro: `Nenhum cliente cadastrado.` quando não houver registros.
  - Resumo de paginação em português (`Mostrando X a Y de Z resultados`) e navegação via `pagination.produtos` com `ariaLabel` `'Paginação de clientes'`.
  - Exclusão via formulário `POST` + `@csrf` + `@method('DELETE')` com confirmação explícita no navegador (`onsubmit="return confirm('Deseja excluir este cliente?');"`).
- **Formulário (`clientes.create` e `clientes.edit`)**:
  - Usa parcial compartilhado `resources/views/clientes/_form.blade.php`.
  - Exibe erros inline por campo (`is-invalid` + `invalid-feedback`) em português e preserva valores enviados (`old(...)`).
  - Na edição, envia `@method('PUT')` e carrega os valores atuais do cliente.
- **Detalhes (`clientes.show`)**:
  - Exibe `ID`, `Nome`, `Documento`, `E-mail`, `Endereço`, `Telefone` e botões `Editar`, `Excluir` (com confirmação) e `Voltar`.
- **Mensagens flash**:
  - Cadastro: `Cliente cadastrado com sucesso.`
  - Atualização: `Cliente atualizado com sucesso.`
  - Exclusão bem-sucedida: `Cliente excluído com sucesso.`
  - Exclusão bloqueada por vínculo futuro: `Este cliente possui registros vinculados e não pode ser excluído.`
