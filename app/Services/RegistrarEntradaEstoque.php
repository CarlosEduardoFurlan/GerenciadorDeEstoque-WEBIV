<?php

namespace App\Services;

use App\Models\ItemCompra;
use App\Models\Produto;
use Illuminate\Support\Collection;
use LogicException;
use UnexpectedValueException;

class RegistrarEntradaEstoque
{
    /**
     * @param  iterable<ItemCompra>  $itens
     * @param  Collection<int, Produto>  $produtos  Produtos carregados e bloqueados pela compra.
     */
    public function registrar(iterable $itens, Collection $produtos): void
    {
        $entradas = [];

        foreach ($itens as $item) {
            if (! $item instanceof ItemCompra || ! $item->exists) {
                throw new LogicException('A entrada de estoque exige itens de compra persistidos.');
            }

            $produtoId = (int) $item->produto_id;
            $produto = $produtos->get($produtoId);

            if (! $produto instanceof Produto || (int) $produto->getKey() !== $produtoId) {
                throw new LogicException('O produto do item de compra não está carregado para atualização de estoque.');
            }

            $quantidadeBruta = $item->getRawOriginal('quantidade');
            $quantidade = is_int($quantidadeBruta)
                ? $quantidadeBruta
                : (is_string($quantidadeBruta) && ctype_digit($quantidadeBruta) ? (int) $quantidadeBruta : null);

            if ($quantidade === null || $quantidade < 1 || $quantidade > 4_294_967_295) {
                throw new UnexpectedValueException('A quantidade do item de compra deve ser um inteiro positivo válido.');
            }

            if ((int) $produto->quantidade_estoque > 4_294_967_295 - $quantidade) {
                throw new UnexpectedValueException('A entrada excede o limite de quantidade em estoque do produto.');
            }

            $entradas[] = [$produto, $quantidade];
        }

        foreach ($entradas as [$produto, $quantidade]) {
            $produto->increment('quantidade_estoque', $quantidade);
        }
    }
}
