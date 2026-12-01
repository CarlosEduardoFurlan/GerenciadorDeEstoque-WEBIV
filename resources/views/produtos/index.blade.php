@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Produtos</h1>
        <a class="btn btn-primary" href="{{ route('produtos.create') }}">
            <i class="bi bi-plus-lg"></i> Novo produto
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Descrição</th>
                    <th>Categoria</th>
                    <th class="text-end">Valor de compra</th>
                    <th class="text-end">Valor de venda</th>
                    <th class="text-center">Estoque</th>
                    <th class="text-center">Imagem</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($produtos as $produto)
                    <tr>
                        <td>{{ $produto->id }}</td>
                        <td>{{ $produto->descricao }}</td>
                        <td>{{ $produto->categoria?->descricao }}</td>
                        <td class="text-end">R$ {{ number_format((float) $produto->valor_compra, 2, ',', '.') }}</td>
                        <td class="text-end">R$ {{ number_format((float) $produto->valor_venda, 2, ',', '.') }}</td>
                        <td class="text-center">{{ $produto->quantidade_estoque }}</td>
                        <td class="text-center">
                            @if ($produto->possuiArquivo())
                                <a
                                    href="{{ route('produtos.arquivo', $produto) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-outline-secondary btn-sm"
                                    aria-label="Abrir imagem de {{ $produto->descricao }}"
                                >
                                    <img
                                        src="{{ route('produtos.arquivo', $produto) }}"
                                        alt="Pré-visualização de {{ $produto->descricao }}"
                                        class="rounded"
                                        style="width: 42px; height: 42px; object-fit: cover;"
                                    >
                                    <span class="visually-hidden">Imagem</span>
                                </a>
                            @else
                                <span class="text-muted small">Sem imagem</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('produtos.show', $produto) }}" aria-label="Visualizar {{ $produto->descricao }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a class="btn btn-primary btn-sm" href="{{ route('produtos.edit', $produto) }}" aria-label="Editar {{ $produto->descricao }}">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" action="{{ route('produtos.destroy', $produto) }}" onsubmit="return confirm('Deseja excluir este produto?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit" aria-label="Excluir {{ $produto->descricao }}">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">Nenhum produto cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div class="text-muted small">
            Mostrando {{ $produtos->firstItem() ?? 0 }} a {{ $produtos->lastItem() ?? 0 }} de {{ $produtos->total() }} resultados
        </div>

        {{ $produtos->links('pagination.produtos') }}
    </div>
@endsection
