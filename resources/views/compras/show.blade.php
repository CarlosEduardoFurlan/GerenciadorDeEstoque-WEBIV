@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Detalhes da Compra</h1>
        <a class="btn btn-outline-secondary" href="{{ route('compras.index') }}">Voltar</a>
    </div>

    <dl class="row">
        <dt class="col-sm-3">Documento</dt><dd class="col-sm-9">{{ $compra->documento }}</dd>
        <dt class="col-sm-3">Fornecedor</dt><dd class="col-sm-9">{{ $compra->fornecedor->nome }}</dd>
        <dt class="col-sm-3">Data</dt><dd class="col-sm-9">{{ $compra->data->format('d/m/Y') }}</dd>
        <dt class="col-sm-3">Forma de pagamento</dt><dd class="col-sm-9">{{ $compra->formaPagamento->descricao }}</dd>
        <dt class="col-sm-3">Valor total</dt><dd class="col-sm-9">R$ {{ number_format((float) $compra->valor, 2, ',', '.') }}</dd>
    </dl>

    <h2 class="h5 mt-4">Itens</h2>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead><tr><th>Produto</th><th>Quantidade</th><th>Valor unitário</th><th>Valor total</th></tr></thead>
            <tbody>
                @foreach ($compra->itens as $item)
                    <tr>
                        <td>{{ $item->produto->descricao }}</td>
                        <td>{{ $item->quantidade }}</td>
                        <td>R$ {{ number_format((float) $item->valor_unitario, 2, ',', '.') }}</td>
                        <td>R$ {{ number_format((float) $item->valor_total, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="h5 mt-4">Contas a pagar</h2>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th scope="col">Vencimento</th>
                    <th scope="col">Valor</th>
                    <th scope="col">Situação</th>
                    <th scope="col">Data de pagamento</th>
                    <th scope="col">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($compra->contasPagar as $conta)
                    <tr>
                        <td>{{ $conta->data_vencimento->format('d/m/Y') }}</td>
                        <td class="text-nowrap">R$ {{ number_format((float) $conta->valor, 2, ',', '.') }}</td>
                        <td>{{ $conta->situacao }}</td>
                        <td>{{ $conta->data_pagamento?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            @if ($conta->podeBaixar())
                                <a class="btn btn-outline-primary btn-sm text-nowrap"
                                    href="{{ route('contas-pagar.baixa.form', $conta) }}">Dar baixa</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Nenhuma conta a pagar gerada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
