<?php

namespace App\Http\Controllers;

use App\Http\Requests\VendaRequest;
use App\Models\Cliente;
use App\Models\FormaPagamento;
use App\Models\Produto;
use App\Models\Venda;
use App\Services\RegistrarVendaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VendaController extends Controller
{
    public function index(): View
    {
        $vendas = Venda::with('cliente')->latest('data')->latest('id')->paginate(10);

        return view('vendas.index', compact('vendas'));
    }

    public function create(): View
    {
        $chaveRegistro = old('chave_registro');
        $itens = old('itens', []);
        $itens = is_array($itens) ? array_filter($itens, 'is_array') : [];
        $itens = array_filter($itens, fn ($indice): bool => is_int($indice) && $indice >= 0, ARRAY_FILTER_USE_KEY);

        return view('vendas.form', [
            'clientes' => Cliente::orderBy('nome')->orderBy('id')->get(),
            'formasPagamento' => FormaPagamento::orderBy('descricao')->orderBy('id')->get(),
            'produtos' => Produto::orderBy('descricao')->orderBy('id')->get(),
            'chaveRegistro' => is_string($chaveRegistro) && Str::isUuid($chaveRegistro) ? $chaveRegistro : Str::uuid(),
            'itens' => $itens ?: [[]],
        ]);
    }

    public function store(VendaRequest $request, RegistrarVendaService $registrarVenda): RedirectResponse
    {
        $venda = $registrarVenda->executar($request->validated());

        return to_route('vendas.show', $venda)->with('success', $venda->wasRecentlyCreated
            ? 'Venda registrada. A confirmação por e-mail entrou na fila de envio.'
            : 'Esta venda já foi registrada.');
    }

    public function show(Venda $venda): View
    {
        $venda->load(['cliente', 'formaPagamento', 'itens.produto', 'contasReceber']);

        return view('vendas.show', compact('venda'));
    }
}
