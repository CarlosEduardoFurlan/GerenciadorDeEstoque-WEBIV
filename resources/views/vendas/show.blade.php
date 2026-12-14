@extends('template')

@section('conteudo')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="h3 mb-0">Venda {{ $venda->documento }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('vendas.index') }}">Voltar às vendas</a>
    </div>

    <dl class="row g-2 mb-4">
        <div class="col-sm-6 col-lg-3">
            <dt>Cliente</dt>
            <dd>{{ $venda->cliente->nome }}</dd>
        </div>
        <div class="col-sm-6 col-lg-3">
            <dt>Data</dt>
            <dd>{{ $venda->data->format('d/m/Y') }}</dd>
        </div>
        <div class="col-sm-6 col-lg-3">
            <dt>Forma de pagamento</dt>
            <dd>{{ $venda->formaPagamento->descricao }}</dd>
        </div>
        <div class="col-sm-6 col-lg-3">
            <dt>Total da venda</dt>
            <dd>R$ {{ number_format($venda->valor, 2, ',', '.') }}</dd>
        </div>
    </dl>

    <h2 class="h5">Itens da venda</h2>
    <div class="table-responsive mb-4">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th scope="col">Produto</th>
                    <th scope="col" class="text-end">Quantidade</th>
                    <th scope="col" class="text-end">Valor unitário</th>
                    <th scope="col" class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($venda->itens as $item)
                    <tr>
                        <td>{{ $item->produto->descricao }}</td>
                        <td class="text-end">{{ $item->quantidade }}</td>
                        <td class="text-end text-nowrap">R$ {{ number_format($item->valor_unitario, 2, ',', '.') }}</td>
                        <td class="text-end text-nowrap">R$ {{ number_format($item->valor_total, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="h5">Parcelas a receber</h2>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Parcela</th>
                    <th scope="col">Vencimento</th>
                    <th scope="col" class="text-end">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($venda->contasReceber as $conta)
                    <tr>
                        <th scope="row">{{ $loop->iteration }}</th>
                        <td>{{ $conta->data_vencimento->format('d/m/Y') }}</td>
                        <td class="text-end text-nowrap">R$ {{ number_format($conta->valor, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
