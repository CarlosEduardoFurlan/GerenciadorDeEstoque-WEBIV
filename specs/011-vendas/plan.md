# Plano de implementação — Vendas e e-mail

**Branch** `feature/011-vendas` · **Data** 2026-12-13 · [Especificação](spec.md)

## Resumo

Adicionar registro, listagem e detalhe de vendas. Um serviço transacional grava a venda e os itens, desconta o estoque, gera as contas e grava o trabalho de envio da confirmação. O worker entrega o e-mail fora da requisição.

## Contexto técnico

- PHP 8.3+, Laravel 13, Breeze, SQLite, Eloquent, Blade, Bootstrap 5 e Vite.
- Rotas web autenticadas e formulário com Form Request. JavaScript adiciona e remove linhas do formulário.
- PHPUnit com SQLite para validar as rotas, o serviço, a integridade das referências, a fila e o conteúdo do e-mail.
- A listagem pagina 10. O formulário carrega catálogos existentes. O detalhe carrega os vínculos de uma venda.
- A fila de vendas usa a tabela `jobs` existente na mesma conexão da transação. O worker realiza até três tentativas com intervalo de 60 segundos.

## Verificação da constituição

| Princípio | Aplicação |
| --- | --- |
| I, II, IX — Escopo e processo | Design segue DE VENDA, Spec 004 e separação da Spec 012. A análise precede a implementação. |
| III, VI, VIII — Arquitetura | Rotas existentes, Breeze, MVC convencional e entidades em português. |
| IV, V — Dados e regras | Migrations SQLite, referências restritas, decimais calculados em centavos e uma transação para a venda. |
| VII — Verificação | Form Request, 10 por página, cenários de erro automatizados e roteiro executável. |

## Estrutura

```text
app/
├── Http/Controllers/VendaController.php
├── Http/Requests/VendaRequest.php
├── Mail/VendaRegistrada.php
├── Models/{Venda,ItemVenda,ContaReceber}.php
└── Services/RegistrarVendaService.php
config/queue.php
database/migrations/*_create_{venda,item_venda,conta_receber}_table.php
resources/views/{vendas,emails}/
routes/web.php
tests/Feature/VendaTest.php
```

## Fase 0 — Pesquisa

[Decisões de integração](research.md) cobre travamento do SQLite, cálculo financeiro, reenvio e envio fora da transação.

## Fase 1 — Design

- [Modelo de dados](data-model.md)
- [Rotas, formulário e contrato do e-mail](contracts/routes-and-ui.md)
- [Roteiro de verificação](quickstart.md)

O design atende aos controles de autenticação, persistência, consistência financeira, estoque, paginação e testes da constituição.
