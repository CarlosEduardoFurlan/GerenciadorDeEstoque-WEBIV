<?php

namespace App\Http\Controllers;

use App\Http\Requests\BaixarContaReceberRequest;
use App\Http\Requests\RelatorioContaReceberRequest;
use App\Models\ContaReceber;
use App\Services\RelatorioContaReceberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContaReceberController extends Controller
{
    public function index(): View
    {
        $contas = ContaReceber::with(['cliente', 'venda'])
            ->orderBy('data_vencimento')
            ->orderBy('id')
            ->paginate(10);

        return view('contas_receber.index', compact('contas'));
    }

    public function formularioBaixa(ContaReceber $contaReceber): View|RedirectResponse
    {
        if (! $contaReceber->podeBaixar()) {
            return to_route('contas-receber.index')->with('error', 'Esta conta já foi recebida.');
        }

        return view('contas_receber.baixa', [
            'conta' => $contaReceber->load(['cliente', 'venda']),
            'hoje' => today()->toDateString(),
        ]);
    }

    public function baixar(BaixarContaReceberRequest $request, ContaReceber $contaReceber): RedirectResponse
    {
        if (! $contaReceber->baixar($request->validated('data_pagamento'))) {
            return to_route('contas-receber.index')->with('error', 'Esta conta já foi recebida.');
        }

        return to_route('contas-receber.index')->with('success', 'Baixa registrada com sucesso.');
    }

    public function relatorio(RelatorioContaReceberRequest $request, RelatorioContaReceberService $servico): View
    {
        $dados = $request->validated();
        $resultado = isset($dados['gerar'])
            ? $servico->gerar($dados['data_inicio'], $dados['data_fim'])
            : ['contas' => null, 'totais' => null];

        return view('contas_receber.relatorio', [
            ...$resultado,
            'filtros' => isset($dados['gerar']) ? $dados : null,
        ]);
    }
}
