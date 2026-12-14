# Data Model: Entrada no Estoque após Compra

## Produto (definido pela Spec 002)

Produto existente que possui a quantidade em estoque a ser acrescida. `quantidade_estoque` é `unsignedInteger`, obrigatória e não negativa; o model aplica cast `integer`. Esta Spec não cria nem redefine esse campo.

## Compra e ItemCompra (definidos pela Spec 005)

- **Compra**: registro novo confirmado no fluxo da Spec 005.
- **Compra**: `App\Models\Compra`, criada pela Spec 005 dentro de `RegistrarCompraService::executar()`.
- **ItemCompra**: `App\Models\ItemCompra`, tabela `item_compra`; associa `compra_id`, `produto_id` e `quantidade` inteira positiva. A relação `Compra::itens()` expõe as linhas e há unicidade em (`compra_id`, `produto_id`).

## Regra do agregado

Para cada produto `p` presente em uma compra nova `c`, o estoque resultante é o estoque anterior de `p` acrescido da quantidade inteira de seu item. A Spec 005 garante no máximo um item por produto na compra.

Conceitualmente:

```text
estoque_final(p) = estoque_anterior(p) + quantidade(item de p na compra nova)
```

O conjunto de gravações da compra, dos efeitos das Specs 006/007 e dos acréscimos de estoque deve ser integral ou não ocorrer, conforme o limite transacional da Spec 005.

## Fora do modelo desta Spec

- Cadastro, campos, migrations e relacionamentos de Produto;
- Cadastro, campos, migrations e relacionamentos de Compra e ItemCompra;
- custo de compra do produto;
- contas a pagar;
- venda ou saída de estoque;
- histórico de movimentações.

