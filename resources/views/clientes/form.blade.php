@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ $cliente->exists ? 'Editar cliente' : 'Novo cliente' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('clientes.index') }}">Voltar</a>
    </div>

    <form
        method="POST"
        action="{{ $cliente->exists ? route('clientes.update', $cliente) : route('clientes.store') }}"
    >
        @csrf
        @if ($cliente->exists)
            @method('PUT')
        @endif

        @include('clientes._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Salvar</button>
            <a class="btn btn-outline-secondary" href="{{ route('clientes.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
