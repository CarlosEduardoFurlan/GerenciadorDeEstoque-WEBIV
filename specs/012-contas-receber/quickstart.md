# Quickstart: Spec 012 — Contas a Receber

Pré-requisitos: executar a aplicação com as migrations e cadastros das Specs 004, 008, 010 e 011. A Spec 011 já gera as parcelas de contas a receber.

1. Entrar como usuário autenticado e abrir Contas a Receber; confirmar estado vazio.
2. Registrar vendas parceladas com vencimento passado, hoje e futuro; manter uma venda fora do período.
3. Confirmar cliente, venda, vencimento, valor e paginação em 10 linhas.
4. Baixar uma parcela com data até hoje; confirmar data registrada e outras parcelas inalteradas.
5. Tentar baixar novamente a parcela e enviar data futura em outra; confirmar preservação e rejeição.
6. Filtrar um período que inclua apenas parte das vendas e conferir totais das parcelas pagas, vencidas e a vencer.
7. Confirmar vencimento hoje como a vencer e totais constantes ao paginar.
8. Testar intervalo inválido, início após fim e visitante não autenticado.

Executar `php artisan test --filter=ContaReceberTest` e `php artisan test`.
