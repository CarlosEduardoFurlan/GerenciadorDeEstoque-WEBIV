<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompraRequest;
use App\Models\Compra;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Services\RegistrarCompraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CompraController extends Controller
{
    public function index(): View
    {
        $compras = Compra::with('fornecedor')
            ->latest('data')
            ->latest('id')
            ->paginate(10);

        return view('compras.index', compact('compras'));
    }

    public function create(): View
    {
        return view('compras.form', [
            'fornecedores' => Fornecedor::query()->orderBy('nome')->get(),
            'formasPagamento' => FormaPagamento::with('itens')->orderBy('descricao')->get(),
            'produtos' => Produto::query()->with('categoria')->orderBy('descricao')->get(),
            'itens' => [['produto_id' => '', 'quantidade' => '', 'valor_unitario' => '']],
        ]);
    }

    public function store(CompraRequest $request, RegistrarCompraService $registrarCompra): RedirectResponse
    {
        $compra = $registrarCompra->executar($request->validated());

        return to_route('compras.index')
            ->with('success', 'Compra registrada com sucesso.');
    }

    public function show(Compra $compra): View
    {
        $compra->load(['fornecedor', 'formaPagamento', 'itens.produto', 'contasPagar']);

        return view('compras.show', compact('compra'));
    }
}
