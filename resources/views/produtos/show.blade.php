@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Detalhes do Produto</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="{{ route('produtos.edit', $produto) }}">Editar</a>
            <form method="POST" action="{{ route('produtos.destroy', $produto) }}" onsubmit="return confirm('Deseja excluir este produto?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Excluir</button>
            </form>
            <a class="btn btn-outline-secondary" href="{{ route('produtos.index') }}">Voltar</a>
        </div>
    </div>

    <dl class="row mb-4">
        <dt class="col-sm-3">ID</dt>
        <dd class="col-sm-9">{{ $produto->id }}</dd>

        <dt class="col-sm-3">Descrição</dt>
        <dd class="col-sm-9">{{ $produto->descricao }}</dd>

        <dt class="col-sm-3">Categoria</dt>
        <dd class="col-sm-9">
            {{ $produto->categoria?->descricao }}
            @if ($produto->categoria)
                <span class="text-muted">
                    (margem: {{ number_format((float) $produto->categoria->margem_lucro, 2, ',', '.') }}%)
                </span>
            @endif
        </dd>

        <dt class="col-sm-3">Valor de compra</dt>
        <dd class="col-sm-9">R$ {{ number_format((float) $produto->valor_compra, 2, ',', '.') }}</dd>

        <dt class="col-sm-3">Valor de venda</dt>
        <dd class="col-sm-9">R$ {{ number_format((float) $produto->valor_venda, 2, ',', '.') }}</dd>

        <dt class="col-sm-3">Quantidade em estoque</dt>
        <dd class="col-sm-9">{{ $produto->quantidade_estoque }}</dd>

        <dt class="col-sm-3">Arquivo anexado</dt>
        <dd class="col-sm-9">
            @if ($produto->possuiArquivo())
                <div class="d-flex flex-column gap-2">
                    @if ($produto->arquivoEhImagem())
                        <div>
                            <img
                                src="{{ route('produtos.arquivo', $produto) }}"
                                alt="Arquivo do produto {{ $produto->descricao }}"
                                class="img-thumbnail"
                                style="max-width: 280px; max-height: 280px; object-fit: contain;"
                            >
                        </div>
                    @endif
                    <div>
                        <a
                            href="{{ route('produtos.arquivo', $produto) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-outline-primary btn-sm"
                        >
                            <i class="bi bi-box-arrow-up-right"></i> Abrir / baixar arquivo ({{ $produto->nomeArquivo() }})
                        </a>
                    </div>
                </div>
            @else
                <span class="text-muted">Nenhum arquivo anexado.</span>
            @endif
        </dd>
    </dl>
@endsection
