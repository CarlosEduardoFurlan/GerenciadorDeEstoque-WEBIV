# Plano — 007 Contas a pagar

Consultar as parcelas criadas pela Spec 005 e registrar a baixa integral de cada uma. A aplicação usa PHP 8.3+, Laravel 13, SQLite, Eloquent, Breeze, Blade, Bootstrap 5 e Vite.

## Implementação

- Aproveitar `ContaPagar`, a migration `2026_12_01_000006_create_conta_pagar_table.php` e os relacionamentos de compra e fornecedor. A transação de `RegistrarCompraService` permanece responsável pela geração das parcelas.
- Usar `ContaPagarController` para consultar com os vínculos carregados em conjunto, ordenar por vencimento e ID crescentes e paginar 10 contas. Declarar os valores `Pendente` e `Paga` no modelo.
- Receber apenas a data validada por `BaixarContaPagarRequest` e usar uma atualização condicional no modelo pelo ID, situação pendente e data de pagamento nula. Um único `UPDATE` grava a baixa e protege a primeira data em envios concorrentes.
- Adicionar a listagem e o formulário em `resources/views/contas_pagar/`, usar a paginação Bootstrap existente em `resources/views/pagination/produtos.blade.php` e integrar a navegação em `template.blade.php` e `compras/show.blade.php`.
- Cobrir o fluxo real de compra e as falhas de baixa em `tests/Feature/ContaPagarTest.php`. Executar a suíte completa e os cenários de [quickstart](quickstart.md).

## Contratos e persistência

- [Rotas e telas](contracts/routes-and-ui.md)
- [Modelo de dados](data-model.md)

A constituição é atendida pela reutilização do SQLite e da autenticação Breeze, MVC, validação via Form Request, estado e data persistidos juntos, valores monetários decimais e paginação de 10 registros.
