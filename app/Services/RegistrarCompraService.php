<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\ContaPagar;
use App\Models\FormaPagamento;
use App\Models\Produto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

class RegistrarCompraService
{
    public function __construct(
        private readonly AtualizarProdutoAposCompraService $atualizarProdutoAposCompra = new AtualizarProdutoAposCompraService,
        private readonly RegistrarEntradaEstoque $registrarEntradaEstoque = new RegistrarEntradaEstoque
    ) {}

    public function executar(array $dados): Compra
    {
        return DB::transaction(function () use ($dados): Compra {
            $formaPagamento = FormaPagamento::with('itens')->findOrFail($dados['forma_pagamento_id']);
            $itens = $dados['itens'];
            $produtoIds = array_column($itens, 'produto_id');

            if (count($produtoIds) !== count(array_unique($produtoIds))) {
                throw new LogicException('Uma compra não pode repetir produtos.');
            }

            $percentuaisCentavos = $formaPagamento->itens
                ->map(fn ($itemForma): int => self::centavos($itemForma->porcentagem));

            if ($formaPagamento->itens->count() !== $formaPagamento->numero_parcelas
                || $percentuaisCentavos->contains(fn (int $percentual): bool => $percentual < 0 || $percentual > 10_000)
                || $percentuaisCentavos->sum() !== 10_000) {
                throw new LogicException('A forma de pagamento deve ter um item válido por parcela e percentuais que somam 100%.');
            }

            $produtos = Produto::query()
                ->with('categoria')
                ->whereIn('id', $produtoIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $valorTotalCentavos = 0;
            $itensCalculados = [];
            $itensCompra = [];

            foreach ($itens as $item) {
                $produto = $produtos->get($item['produto_id']);
                if (! $produto) {
                    throw new LogicException('Produto da compra não encontrado.');
                }

                $unitarioCentavos = self::centavos($item['valor_unitario']);
                $totalItemCentavos = $unitarioCentavos * (int) $item['quantidade'];
                $valorTotalCentavos += $totalItemCentavos;
                $itensCalculados[] = [$produto, $item, $unitarioCentavos, $totalItemCentavos];
            }

            $compra = Compra::create([
                'documento' => $dados['documento'],
                'fornecedor_id' => $dados['fornecedor_id'],
                'data' => $dados['data'],
                'forma_pagamento_id' => $formaPagamento->id,
                'valor' => self::formatarCentavos($valorTotalCentavos),
            ]);

            foreach ($itensCalculados as [$produto, $item, $unitarioCentavos, $totalItemCentavos]) {
                $itemCompra = $compra->itens()->create([
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => self::formatarCentavos($unitarioCentavos),
                    'valor_total' => self::formatarCentavos($totalItemCentavos),
                ]);

                $this->atualizarProdutoAposCompra->atualizarPorItem($itemCompra, $produto);
                $itensCompra[] = $itemCompra;
            }

            $this->registrarEntradaEstoque->registrar($itensCompra, $produtos);

            $valorAlocado = 0;
            foreach ($formaPagamento->itens as $indice => $itemForma) {
                $valorParcela = $indice === $formaPagamento->itens->count() - 1
                    ? $valorTotalCentavos - $valorAlocado
                    : intdiv($valorTotalCentavos * self::centavos($itemForma->porcentagem), 10000);
                $valorAlocado += $valorParcela;

                ContaPagar::create([
                    'documento' => $compra->documento,
                    'fornecedor_id' => $compra->fornecedor_id,
                    'compra_id' => $compra->id,
                    'data_vencimento' => Carbon::parse($compra->data)->addDays($itemForma->dia)->toDateString(),
                    'valor' => self::formatarCentavos($valorParcela),
                    'situacao' => ContaPagar::PENDENTE,
                ]);
            }

            return $compra->load(['itens.produto', 'contasPagar']);
        });
    }

    private static function centavos(string|int|float $valor): int
    {
        $normalizado = str_replace(',', '.', (string) $valor);
        [$inteiro, $decimal] = array_pad(explode('.', $normalizado, 2), 2, '0');

        return ((int) $inteiro * 100) + (int) str_pad(substr($decimal, 0, 2), 2, '0');
    }

    private static function formatarCentavos(int $valor): string
    {
        return sprintf('%d.%02d', intdiv($valor, 100), $valor % 100);
    }
}
