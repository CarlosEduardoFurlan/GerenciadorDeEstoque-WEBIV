<?php

namespace App\Services;

use App\Models\ItemCompra;
use App\Models\Produto;
use InvalidArgumentException;
use LogicException;

class AtualizarProdutoAposCompraService
{
    public function atualizarPorItem(ItemCompra $itemCompra, ?Produto $produto = null): Produto
    {
        if (! $itemCompra->exists) {
            throw new LogicException('A atualização financeira exige um item de compra persistido.');
        }

        if ($produto !== null && (int) $produto->id !== (int) $itemCompra->produto_id) {
            throw new LogicException('O produto informado não corresponde ao item da compra.');
        }

        $produtoAlvo = $produto ?? Produto::query()
            ->with('categoria')
            ->findOrFail($itemCompra->produto_id);

        if (! $produtoAlvo->relationLoaded('categoria')) {
            $produtoAlvo->load('categoria');
        }

        $categoria = $produtoAlvo->categoria;
        if ($categoria === null) {
            throw new LogicException('Produto sem categoria vinculada para recálculo do valor de venda.');
        }

        $valores = $this->calcularValoresFinanceiros(
            (string) $itemCompra->valor_unitario,
            (string) $categoria->margem_lucro,
        );

        $produtoAlvo->update($valores);

        return $produtoAlvo;
    }

    /**
     * @return array{valor_compra: string, valor_venda: string}
     */
    public function calcularValoresFinanceiros(string|int $valorUnitario, string|int $margemLucro): array
    {
        $valorCompra = $this->normalizarDecimal($valorUnitario, permitirZero: false, campo: 'valor unitário');
        $margem = $this->normalizarDecimal($margemLucro, permitirZero: true, campo: 'margem de lucro');

        return [
            'valor_compra' => $valorCompra,
            'valor_venda' => Produto::calcularValorVendaPorMargem($valorCompra, $margem),
        ];
    }

    private function normalizarDecimal(string|int $valor, bool $permitirZero, string $campo): string
    {
        $texto = trim((string) $valor);

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $texto)) {
            throw new InvalidArgumentException("O {$campo} deve ser um decimal não negativo com no máximo duas casas decimais.");
        }

        [$inteiro, $fracao] = array_pad(explode('.', $texto, 2), 2, '');
        $centavos = ((int) $inteiro * 100) + (int) str_pad($fracao, 2, '0');

        if (! $permitirZero && $centavos <= 0) {
            throw new InvalidArgumentException("O {$campo} deve ser maior que zero.");
        }

        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }
}
