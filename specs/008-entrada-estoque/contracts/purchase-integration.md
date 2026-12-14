# Contrato de Integração: Spec 005 → Spec 008

**Status**: Compatibilizado com as Specs 002, 005, 006 e 007 integradas em `development`; política de produto repetido confirmada pelo usuário em 2026-12-07.

## Responsabilidades

- A Spec 005 continua responsável por validar e salvar Compra e ItemCompra.
- A Spec 005 coordena uma única transação para persistir a compra e invocar os efeitos integrados das Specs 006, 007 e 008.
- A Spec 008 fornece somente a operação de entrada do estoque e não cria Controllers, rotas ou CRUD de compras.
- A Spec 006 continua responsável pela atualização de `valor_compra`.
- A Spec 007 continua responsável pelas contas a pagar.

## Entrada conceitual

A operação recebe os `ItemCompra` persistidos da compra nova e os produtos bloqueados já carregados por `RegistrarCompraService`. A Spec 005 rejeita produto repetido e a tabela também impõe unicidade (`compra_id`, `produto_id`); a Spec 008 preserva esse contrato.

## Atomicidade e resultado

- O chamador da Spec 005 é dono do limite da transação abrangendo compra e efeitos 006/007/008.
- Se qualquer efeito falhar, o fluxo de compra deve reverter todos os dados do registro e efeitos envolvidos.
- A operação da Spec 008 não deve confirmar uma transação independente nem deixar efeito de estoque confirmado sem a compra.
- `RegistrarCompraService::executar()` é dono da transação. `RegistrarEntradaEstoque` não abre nem confirma transação própria; exceções se propagam ao `DB::transaction()` existente.

## Contrato confirmado para implementação

1. Serviço da Spec 008: `App\Services\RegistrarEntradaEstoque::registrar(iterable $itens, Collection $produtos): void`.
2. Integração: depois de persistir os itens e atualizar os valores financeiros via Spec 006, `RegistrarCompraService` chama o serviço de estoque uma vez antes de criar as contas a pagar.
3. O serviço valida que as quantidades sejam inteiras positivas e incrementa somente os produtos da coleção bloqueada; uma referência ausente causa exceção.
4. Produto usa `quantidade_estoque` (`unsignedInteger`); ItemCompra usa `quantidade` inteira positiva. Efeitos de estoque, custo e contas a pagar são abrangidos pela transação externa da compra.

