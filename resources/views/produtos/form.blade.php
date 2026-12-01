@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ $produto->exists ? 'Editar produto' : 'Novo produto' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('produtos.index') }}">Voltar</a>
    </div>

    @if ($categorias->isEmpty())
        <div class="alert alert-warning" role="alert">
            Nenhuma categoria cadastrada. Cadastre ao menos uma categoria antes de criar produtos.
            <a class="alert-link" href="{{ route('categorias.create') }}">Cadastrar categoria</a>.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $produto->exists ? route('produtos.update', $produto) : route('produtos.store') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($produto->exists)
            @method('PUT')
        @endif

        @include('produtos._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary" @disabled($categorias->isEmpty())>Salvar</button>
            <a class="btn btn-outline-secondary" href="{{ route('produtos.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
