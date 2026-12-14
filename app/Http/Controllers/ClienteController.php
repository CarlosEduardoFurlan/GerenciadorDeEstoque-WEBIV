<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(): View
    {
        $clientes = Cliente::query()
            ->orderBy('nome')
            ->orderBy('id')
            ->paginate(10);

        return view('clientes.index', compact('clientes'));
    }

    public function create(): View
    {
        return view('clientes.form', ['cliente' => new Cliente]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        Cliente::create($request->validated());

        return to_route('clientes.index')
            ->with('success', 'Cliente cadastrado com sucesso.');
    }

    public function show(Cliente $cliente): View
    {
        return view('clientes.show', compact('cliente'));
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.form', compact('cliente'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return to_route('clientes.index')
            ->with('success', 'Cliente atualizado com sucesso.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        $excluido = DB::transaction(function () use ($cliente): bool {
            foreach (['venda', 'conta_receber'] as $tabela) {
                if (
                    Schema::hasTable($tabela)
                    && Schema::hasColumn($tabela, 'cliente_id')
                    && DB::table($tabela)->where('cliente_id', $cliente->id)->exists()
                ) {
                    return false;
                }
            }

            $cliente->delete();

            return true;
        });

        return $excluido
            ? to_route('clientes.index')->with('success', 'Cliente excluído com sucesso.')
            : to_route('clientes.index')->with('error', 'Este cliente possui registros vinculados e não pode ser excluído.');
    }
}
