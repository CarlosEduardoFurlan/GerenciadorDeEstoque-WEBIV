# Contract: Serviço de Atualização Financeira e Integração com Compras

A Spec 006 não adiciona novas rotas HTTP nem telas Blade; ela define o contrato interno de domínio consumido por `RegistrarCompraService` no fluxo existente `POST /compras` (`compras.store`).

## Contrato de `App\Services\AtualizarProdutoAposCompraService`

### Método principal

```php
public function atualizarPorItem(ItemCompra $itemCompra, ?Produto $produto = null): Produto
```

### Pré-condições

1. `$itemCompra->exists` DEVE ser `true` (a atualização só ocorre para item efetivamente persistido).
2. Se `$produto` for informado, `$produto->id` DEVE coincidir com `$itemCompra->produto_id`.
3. `$itemCompra->valor_unitario` DEVE representar valor monetário estritamente positivo (`> 0`) com no máximo duas casas decimais.
4. O `Produto` DEVE possuir uma `Categoria` vinculada válida (`$produto->categoria !== null`).

### Pós-condições (sucesso)

1. `produto.valor_compra` é persistido com o valor unitário normalizado (`decimal(12, 2)`, sem média aritmética).
2. `produto.valor_venda` é persistido com `Produto::calcularValorVendaPorMargem($valorCompra, (string) $categoria->margem_lucro)`.
3. `produto.quantidade_estoque` NÃO é modificado por este método (responsabilidade preservada no fluxo da compra/Spec 008).
4. Retorna a instância atualizada de `Produto`.

### Tratamento de erros

- `InvalidArgumentException`: quando `$itemCompra->valor_unitario` for vazio, não numérico, `<= 0` ou possuir mais de duas casas decimais.
- `LogicException`: quando `$itemCompra` não estiver persistido, `$produto` não corresponder a `$itemCompra->produto_id` ou o produto não possuir categoria vinculada.
- Qualquer exceção (incluindo `QueryException`) propaga para a `DB::transaction()` externa em `RegistrarCompraService`, garantindo rollback integral.

### Método auxiliar puro

```php
public function calcularValoresFinanceiros(string|int $valorUnitario, string|int $margemLucro): array
```

- Valida e normaliza `$valorUnitario` (positivo, até 2 casas decimais) e `$margemLucro` (não negativa, até 2 casas decimais).
- Retorna `['valor_compra' => string, 'valor_venda' => string]` usando exclusivamente aritmética inteira de centavos via `Produto::calcularValorVendaPorMargem()`.

## Contrato de integração com `RegistrarCompraService`

- `RegistrarCompraService` recebe `AtualizarProdutoAposCompraService` via injeção de dependência no construtor (com default `new AtualizarProdutoAposCompraService` para compatibilidade retroativa).
- Carrega os produtos da compra com `Produto::query()->with('categoria')->whereIn('id', $produtoIds)->lockForUpdate()->get()->keyBy('id')`.
- Para cada item calculado dentro de `DB::transaction()`:
  1. Persiste `$itemCompra = $compra->itens()->create(...)`.
  2. Executa `$this->atualizarProdutoAposCompra->atualizarPorItem($itemCompra, $produto)`.
  3. Mantém o incremento de `quantidade_estoque` no produto.
- Nenhuma rota HTTP, View ou contrato de resposta de `CompraController` é quebrado.
