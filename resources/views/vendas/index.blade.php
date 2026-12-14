@extends('template')

@section('conteudo')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="h3 mb-0">Vendas</h1>
        <a class="btn btn-primary" href="{{ route('vendas.create') }}">Nova venda</a>
    </div>

    @if ($vendas->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th scope="col">Documento</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Data</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col" class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vendas as $venda)
                        <tr>
                            <td>{{ $venda->documento }}</td>
                            <td>{{ $venda->cliente->nome }}</td>
                            <td>{{ $venda->data->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap">R$ {{ number_format($venda->valor, 2, ',', '.') }}</td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('vendas.show', $venda) }}"
                                    aria-label="Detalhes da venda {{ $venda->documento }}">Detalhes</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="mb-3">{{ $vendas->total() ? 'Nenhuma venda nesta página.' : 'Nenhuma venda registrada.' }}</p>
    @endif

    {{ $vendas->links() }}
@endsection
