<?php

namespace App\Services;

use App\Mail\VendaRegistrada;
use App\Models\FormaPagamento;
use App\Models\ItemFormaPagamento;
use App\Models\Produto;
use App\Models\Venda;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class RegistrarVendaService
{
    private const LIMITE_EM_CENTAVOS = 999_999_999_999;

    public function executar(array $dados): Venda
    {
        return DB::transaction(function () use ($dados): Venda {
            // A primeira escrita reserva o registro no SQLite antes de consultar o estoque.
            $venda = Venda::createOrFirst(['chave_registro' => $dados['chave_registro']], [
                'documento' => $dados['documento'],
                'cliente_id' => $dados['cliente_id'],
                'data' => $dados['data'],
                'forma_pagamento_id' => $dados['forma_pagamento_id'],
                'valor' => '0.00',
            ]);

            if (! $venda->wasRecentlyCreated) {
                return $venda;
            }

            $forma = FormaPagamento::with('itens')->findOrFail($venda->forma_pagamento_id);
            $total = $this->registrarItens($venda, $dados['itens']);
            $this->gerarContasReceber($venda, $forma, $total);
            $venda->update(['valor' => self::decimal($total)]);

            $confirmacao = new VendaRegistrada($venda);
            Mail::to($venda->cliente->email)->queue($confirmacao->onConnection('vendas')->beforeCommit());

            return $venda;
        }, 3);
    }

    private function registrarItens(Venda $venda, array $itens): int
    {
        $produtos = Produto::whereIn('id', array_column($itens, 'produto_id'))->get()->keyBy('id');
        $total = 0;

        foreach ($itens as $indice => $item) {
            $produto = $produtos->get((int) $item['produto_id']);

            if ($produto === null) {
                throw ValidationException::withMessages(["itens.$indice.produto_id" => 'Este produto não está mais disponível.']);
            }

            $quantidade = (int) $item['quantidade'];
            $preco = self::centavos($produto->valor_venda);

            if ($preco <= 0) {
                throw ValidationException::withMessages(["itens.$indice.produto_id" => "O preço de venda de {$produto->descricao} deve ser positivo."]);
            }

            if ($quantidade > intdiv(self::LIMITE_EM_CENTAVOS - $total, $preco)) {
                throw ValidationException::withMessages(['itens' => 'O total da venda excede R$ 9.999.999.999,99.']);
            }

            $alterados = Produto::whereKey($produto->id)
                ->where('quantidade_estoque', '>=', $quantidade)
                ->decrement('quantidade_estoque', $quantidade);

            if ($alterados !== 1) {
                throw ValidationException::withMessages(["itens.$indice.quantidade" => "Estoque insuficiente para {$produto->descricao}."]);
            }

            $subtotal = $preco * $quantidade;
            $total += $subtotal;
            $venda->itens()->create([
                'produto_id' => $produto->id,
                'quantidade' => $quantidade,
                'valor_unitario' => $produto->valor_venda,
                'valor_total' => self::decimal($subtotal),
            ]);
        }

        return $total;
    }

    private function gerarContasReceber(Venda $venda, FormaPagamento $forma, int $total): void
    {
        $diasDisponiveis = $venda->data->diffInDays(CarbonImmutable::parse('9999-12-31'));
        $percentuais = $forma->itens->map(fn (ItemFormaPagamento $item): int => self::centavos($item->porcentagem));

        if ($forma->itens->count() !== $forma->numero_parcelas || $percentuais->sum() !== 10_000
            || $percentuais->contains(fn (int $valor): bool => $valor < 0 || $valor > 10_000)
            || $forma->itens->contains(fn (ItemFormaPagamento $item): bool => $item->dia < 0 || $item->dia > $diasDisponiveis)) {
            throw ValidationException::withMessages(['forma_pagamento_id' => 'A forma de pagamento tem parcelas ou vencimentos inválidos para esta venda.']);
        }

        $ultimaParcelaPositiva = $percentuais->filter()->keys()->last();
        $saldo = $total;

        foreach ($forma->itens as $indice => $parcela) {
            $valor = $indice === $ultimaParcelaPositiva
                ? $saldo
                : intdiv($total * $percentuais[$indice], 10_000);
            $saldo -= $valor;

            $venda->contasReceber()->create([
                'documento' => $venda->documento,
                'cliente_id' => $venda->cliente_id,
                'data_vencimento' => $venda->data->addDays($parcela->dia),
                'valor' => self::decimal($valor),
            ]);
        }
    }

    private static function centavos(string $valor): int
    {
        return (int) str_replace('.', '', $valor);
    }

    private static function decimal(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }
}
