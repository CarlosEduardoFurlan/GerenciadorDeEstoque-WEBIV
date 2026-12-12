@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Detalhes do Cliente</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="{{ route('clientes.edit', $cliente) }}">Editar</a>
            <form method="POST" action="{{ route('clientes.destroy', $cliente) }}" onsubmit="return confirm('Deseja excluir este cliente?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Excluir</button>
            </form>
            <a class="btn btn-outline-secondary" href="{{ route('clientes.index') }}">Voltar</a>
        </div>
    </div>

    <dl class="row mb-0">
        <dt class="col-sm-3">ID</dt>
        <dd class="col-sm-9">{{ $cliente->id }}</dd>

        <dt class="col-sm-3">Nome</dt>
        <dd class="col-sm-9">{{ $cliente->nome }}</dd>

        <dt class="col-sm-3">Documento</dt>
        <dd class="col-sm-9">{{ $cliente->documento }}</dd>

        <dt class="col-sm-3">E-mail</dt>
        <dd class="col-sm-9">{{ $cliente->email }}</dd>

        <dt class="col-sm-3">Endereço</dt>
        <dd class="col-sm-9">{{ $cliente->endereco }}</dd>

        <dt class="col-sm-3">Telefone</dt>
        <dd class="col-sm-9">{{ $cliente->telefone }}</dd>
    </dl>
@endsection
