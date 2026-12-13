<?php

namespace App\Services;

use App\Models\ContaReceber;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use OverflowException;

class RelatorioContaReceberService
{
    /**
     * @return array{contas: LengthAwarePaginator, totais: array{pagas: string, nao_pagas_vencidas: string, nao_pagas_a_vencer: string}}
     */
    public function gerar(string $dataInicio, string $dataFim): array
    {
        $consulta = ContaReceber::query()
            ->with(['cliente', 'venda'])
            ->whereHas('venda', fn (Builder $venda) => $venda
                ->whereDate('data', '>=', $dataInicio)
                ->whereDate('data', '<=', $dataFim))
            ->orderBy('data_vencimento')
            ->orderBy('id');

        $totaisCentavos = [
            'pagas' => 0,
            'nao_pagas_vencidas' => 0,
            'nao_pagas_a_vencer' => 0,
        ];

        (clone $consulta)->get()->each(function (ContaReceber $conta) use (&$totaisCentavos): void {
            $grupo = $conta->data_pagamento !== null
                ? 'pagas'
                : ($conta->data_vencimento->lt(today()) ? 'nao_pagas_vencidas' : 'nao_pagas_a_vencer');
            $centavos = self::centavos((string) $conta->valor);

            if ($centavos > PHP_INT_MAX - $totaisCentavos[$grupo]) {
                throw new OverflowException('O total do relatório excede o limite numérico suportado.');
            }

            $totaisCentavos[$grupo] += $centavos;
        });

        $contas = $consulta->paginate(10)->withQueryString();

        return [
            'contas' => $contas,
            'totais' => array_map(self::decimal(...), $totaisCentavos),
        ];
    }

    private static function centavos(string $valor): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $valor, $partes)) {
            throw new OverflowException('O valor da parcela não está no formato monetário esperado.');
        }

        $inteiro = (int) $partes[1];
        $fracao = (int) str_pad($partes[2] ?? '', 2, '0');

        if ($inteiro > intdiv(PHP_INT_MAX - $fracao, 100)) {
            throw new OverflowException('O valor da parcela excede o limite numérico suportado.');
        }

        return $inteiro * 100 + $fracao;
    }

    private static function decimal(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }
}
