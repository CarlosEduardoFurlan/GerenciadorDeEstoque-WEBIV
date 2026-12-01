@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Compras</h1>
        <a class="btn btn-primary" href="{{ route('compras.create') }}">Nova compra</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead>
                <tr><th>Documento</th><th>Fornecedor</th><th>Data</th><th class="text-end">Valor</th><th>Ações</th></tr>
            </thead>
            <tbody>
                @forelse ($compras as $compra)
                    <tr>
                        <td>{{ $compra->documento }}</td>
                        <td>{{ $compra->fornecedor->nome }}</td>
                        <td>{{ $compra->data->format('d/m/Y') }}</td>
                        <td class="text-end">R$ {{ number_format((float) $compra->valor, 2, ',', '.') }}</td>
                        <td><a class="btn btn-outline-secondary btn-sm" href="{{ route('compras.show', $compra) }}">Visualizar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Nenhuma compra cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div class="text-muted small">Mostrando {{ $compras->firstItem() ?? 0 }} a {{ $compras->lastItem() ?? 0 }} de {{ $compras->total() }} resultados</div>
        {{ $compras->links('pagination.produtos') }}
    </div>
@endsection
