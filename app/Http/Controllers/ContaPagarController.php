<?php

namespace App\Http\Controllers;

use App\Http\Requests\BaixarContaPagarRequest;
use App\Models\ContaPagar;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContaPagarController extends Controller
{
    public function index(): View
    {
        $contas = ContaPagar::with(['fornecedor', 'compra'])
            ->orderBy('data_vencimento')
            ->orderBy('id')
            ->paginate(10);

        return view('contas_pagar.index', compact('contas'));
    }

    public function formularioBaixa(ContaPagar $contaPagar): View|RedirectResponse
    {
        if (! $contaPagar->podeBaixar()) {
            return to_route('contas-pagar.index')->with('error', 'Esta conta já foi baixada.');
        }

        return view('contas_pagar.baixa', [
            'conta' => $contaPagar->load('fornecedor'),
            'hoje' => today()->toDateString(),
        ]);
    }

    public function baixar(BaixarContaPagarRequest $request, ContaPagar $contaPagar): RedirectResponse
    {
        if (! $contaPagar->baixar($request->validated('data_pagamento'))) {
            return to_route('contas-pagar.index')->with('error', 'Esta conta já foi baixada.');
        }

        return to_route('contas-pagar.index')->with('success', 'Baixa registrada com sucesso.');
    }
}
