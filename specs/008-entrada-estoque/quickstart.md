# Quickstart: Validação da Spec 008

## Pré-requisitos

As Specs 002, 005, 006 e 007 estão integradas à branch. Produto e ItemCompra usam quantidades inteiras. A Spec 005 rejeita produto repetido na mesma compra.

## Preparação

```powershell
composer install
php artisan migrate:fresh --env=testing
php artisan test --filter=EntradaEstoqueCompraTest
```

## Cenário 1 — Entrada de um produto

1. Criar produto com estoque inicial conhecido.
2. Registrar nova compra contendo uma linha para esse produto.
3. Consultar o produto após confirmar a compra.

**Esperado**: o estoque final é o estoque inicial acrescido da quantidade inteira comprada.

## Cenário 2 — Entrada de vários produtos

1. Criar três produtos com estoques iniciais conhecidos.
2. Registrar uma compra com quantidades diferentes dos três produtos.
3. Consultar todos os produtos.

**Esperado**: cada produto recebe somente a quantidade das linhas que o referenciam.

## Cenário 3 — Produto não comprado

1. Manter um produto fora dos itens da compra.
2. Registrar compra para outros produtos e consultar o produto não incluído.

**Esperado**: seu estoque permanece igual.

## Cenário 4 — Rejeitar produto repetido

1. Tentar registrar uma compra com o mesmo produto em duas linhas.

**Esperado**: a validação da Spec 005 rejeita o envio; compra e estoque permanecem inalterados.

## Cenário 5 — Falha no processamento

1. Preparar uma compra com mais de um item.
2. Simular uma falha durante um dos efeitos coordenados do registro.
3. Consultar a compra e estoques envolvidos.

**Esperado**: a compra e todos os efeitos coordenados são revertidos; não há atualização parcial.

## Cenário 6 — Limite do estoque

1. Preparar produto com estoque no limite de `unsignedInteger`.
2. Tentar registrar compra com quantidade positiva desse produto.

**Esperado**: a compra é rejeitada e compra, custo, contas a pagar e estoque permanecem inalterados.

## Suíte completa

```powershell
php artisan test
```

Confirmar também que os testes existentes de categorias, fornecedores, formas de pagamento e autenticação continuam aprovados.

