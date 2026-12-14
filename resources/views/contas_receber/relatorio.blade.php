@extends('template')

@section('conteudo')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="h3 mb-0">Relatório de contas a receber</h1>
        <a class="btn btn-outline-secondary" href="{{ route('contas-receber.index') }}">Voltar às contas</a>
    </div>

    <form method="GET" action="{{ route('contas-receber.relatorio') }}" class="row g-3 align-items-end mb-4">
        <input type="hidden" name="gerar" value="1">
        <div class="col-sm-6 col-lg-3">
            <label for="data_inicio" class="form-label">Data inicial da venda</label>
            <input type="date" id="data_inicio" name="data_inicio" required
                value="{{ old('data_inicio', $filtros['data_inicio'] ?? '') }}"
                class="form-control @error('data_inicio') is-invalid @enderror"
                @error('data_inicio') aria-invalid="true" aria-describedby="data_inicio_erro" @enderror>
            @error('data_inicio')<div id="data_inicio_erro" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="data_fim" class="form-label">Data final da venda</label>
            <input type="date" id="data_fim" name="data_fim" required
                value="{{ old('data_fim', $filtros['data_fim'] ?? '') }}"
                class="form-control @error('data_fim') is-invalid @enderror"
                @error('data_fim') aria-invalid="true" aria-describedby="data_fim_erro" @enderror>
            @error('data_fim')<div id="data_fim_erro" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-auto"><button class="btn btn-primary" type="submit">Gerar relatório</button></div>
    </form>

    @if ($totais !== null)
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card h-100 border-success"><div class="card-body">
                <h2 class="h6 text-success">Pagas</h2>
                <p class="h4 mb-0">R$ {{ number_format((float) $totais['pagas'], 2, ',', '.') }}</p>
            </div></div></div>
            <div class="col-md-4"><div class="card h-100 border-danger"><div class="card-body">
                <h2 class="h6 text-danger">Não pagas vencidas</h2>
                <p class="h4 mb-0">R$ {{ number_format((float) $totais['nao_pagas_vencidas'], 2, ',', '.') }}</p>
            </div></div></div>
            <div class="col-md-4"><div class="card h-100 border-primary"><div class="card-body">
                <h2 class="h6 text-primary">Não pagas a vencer</h2>
                <p class="h4 mb-0">R$ {{ number_format((float) $totais['nao_pagas_a_vencer'], 2, ',', '.') }}</p>
            </div></div></div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead><tr>
                    <th scope="col">Documento</th><th scope="col">Cliente</th><th scope="col">Venda</th>
                    <th scope="col">Data da venda</th><th scope="col">Vencimento</th><th scope="col" class="text-end">Valor</th>
                    <th scope="col">Classificação</th>
                </tr></thead>
                <tbody>
                    @forelse ($contas as $conta)
                        <tr>
                            <td>{{ $conta->documento }}</td>
                            <td>{{ $conta->cliente->nome }}</td>
                            <td><a href="{{ route('vendas.show', $conta->venda) }}">{{ $conta->venda->documento }}</a></td>
                            <td>{{ $conta->venda->data->format('d/m/Y') }}</td>
                            <td>{{ $conta->data_vencimento->format('d/m/Y') }}</td>
                            <td class="text-end text-nowrap">R$ {{ number_format((float) $conta->valor, 2, ',', '.') }}</td>
                            <td>
                                @if ($conta->data_pagamento)
                                    Paga
                                @elseif ($conta->data_vencimento->lt(today()))
                                    Não paga vencida
                                @else
                                    Não paga a vencer
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Nenhuma parcela para o período selecionado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($contas->hasPages())
            <div class="mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                <div class="text-muted small">Mostrando {{ $contas->firstItem() ?? 0 }} a {{ $contas->lastItem() ?? 0 }} de {{ $contas->total() }} resultados</div>
                {{ $contas->links('pagination.produtos', ['ariaLabel' => 'Paginação do relatório de contas a receber']) }}
            </div>
        @endif
    @endif
@endsection
