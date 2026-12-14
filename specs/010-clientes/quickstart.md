# Quickstart: Validação da Spec 010 — Clientes

## Pré-requisitos

- PHP 8.3 ou superior com extensão `pdo_sqlite` habilitada;
- dependências instaladas (`composer install`);
- arquivo `.env` configurado para SQLite com `APP_KEY` gerado;
- banco SQLite migrado (`php artisan migrate`);
- usuário autenticado (Spec 009).

## Preparação e testes automatizados

```powershell
php artisan migrate
php artisan test --filter=ClienteTest
php artisan test
php vendor/bin/pint --dirty --test
```

Todos os testes focados (`ClienteTest` Feature e Unit) e a suíte completa devem passar sem falhas nem regressões.

## Cenário 1 — Proteção por autenticação

1. Sem sessão autenticada, tentar acessar `/clientes`, `/clientes/novo`, `/clientes/1` e `/clientes/1/editar`.

**Esperado**: redirecionamento para `/login` em todas as rotas.

## Cenário 2 — Estado vazio e cadastro válido

1. Autenticar-se e abrir `/clientes`: confirmar a mensagem `Nenhum cliente cadastrado.`.
2. Clicar em `Novo cliente` (`/clientes/novo`).
3. Preencher `nome`, `documento`, `email`, `endereco` e `telefone` com dados válidos e salvar.

**Esperado**: redirecionamento para `/clientes` com mensagem `Cliente cadastrado com sucesso.` e registro visível na listagem.

## Cenário 3 — Validação estrita e ausência de bloqueio por duplicidade

1. Abrir `/clientes/novo` e enviar com campos vazios ou `email` inválido (`email-invalido`) ou `documento`/`telefone` com mais de 30 caracteres.
2. Conferir que nenhum registro foi salvo, os erros aparecem em português por campo e os valores digitados são preservados.
3. Cadastrar um segundo cliente com o mesmo `documento` e o mesmo `email` do Cenário 2.

**Esperado**: o segundo cadastro é aceito normalmente (sem restrição de unicidade).

## Cenário 4 — Paginação de 10 em 10 e ordenação alfabética

1. Garantir a existência de 11 clientes cadastrados.
2. Acessar `/clientes` e conferir 10 registros ordenados por `nome` e o resumo `Mostrando 1 a 10 de 11 resultados`.
3. Avançar para `/clientes?page=2` e conferir o 11º registro.

## Cenário 5 — Visualização e edição

1. Abrir `/clientes/{cliente}` e conferir todos os 6 campos (`id`, `nome`, `documento`, `email`, `endereco`, `telefone`).
2. Abrir `/clientes/{cliente}/editar`, alterar dados válidos e salvar: confirmar atualização sem duplicidade e mensagem `Cliente atualizado com sucesso.`.
3. Tentar salvar edição com `email` inválido: confirmar preservação dos dados anteriores no banco.

## Cenário 6 — Exclusão confirmada e proteção defensiva contra vínculos futuros

1. Excluir um cliente sem vínculos confirmando o diálogo: confirmar remoção e mensagem `Cliente excluído com sucesso.`.
2. Confirmar nos testes automatizados (`ClienteTest`) que, quando tabelas `venda` ou `conta_receber` existirem com registros apontando para `cliente_id`, a exclusão é bloqueada com a mensagem `Este cliente possui registros vinculados e não pode ser excluído.` e o cliente permanece intacto.
