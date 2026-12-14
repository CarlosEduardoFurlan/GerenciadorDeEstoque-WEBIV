@extends('template')

@section('conteudo')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="h3 mb-0">Contas a receber</h1>
        <a class="btn btn-outline-primary" href="{{ route('contas-receber.relatorio') }}">Relatório por período</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead><tr>
                <th scope="col">Documento</th><th scope="col">Cliente</th><th scope="col">Venda</th>
                <th scope="col">Vencimento</th><th scope="col" class="text-end">Valor</th>
                <th scope="col">Situação</th><th scope="col">Data de recebimento</th><th scope="col">Ações</th>
            </tr></thead>
            <tbody>
                @forelse ($contas as $conta)
                    <tr>
                        <td>{{ $conta->documento }}</td>
                        <td>{{ $conta->cliente->nome }}</td>
                        <td><a href="{{ route('vendas.show', $conta->venda) }}">Venda {{ $conta->venda->documento }}</a></td>
                        <td>{{ $conta->data_vencimento->format('d/m/Y') }}</td>
                        <td class="text-end text-nowrap">R$ {{ number_format((float) $conta->valor, 2, ',', '.') }}</td>
                        <td>
                            @if ($conta->data_pagamento)
                                Paga
                            @elseif ($conta->data_vencimento->lt(today()))
                                Pendente — vencida
                            @else
                                Pendente
                            @endif
                        </td>
                        <td>{{ $conta->data_pagamento?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            @if ($conta->podeBaixar())
                                <a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('contas-receber.baixa.form', $conta) }}">Dar baixa</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">Nenhuma conta a receber.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($contas->hasPages())
        <div class="mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div class="text-muted small">Mostrando {{ $contas->firstItem() ?? 0 }} a {{ $contas->lastItem() ?? 0 }} de {{ $contas->total() }} resultados</div>
            {{ $contas->links('pagination.produtos', ['ariaLabel' => 'Paginação de contas a receber']) }}
        </div>
    @endif
@endsection
