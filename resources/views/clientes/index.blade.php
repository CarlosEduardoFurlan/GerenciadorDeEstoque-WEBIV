@extends('template')

@section('conteudo')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Clientes</h1>
        <a class="btn btn-primary" href="{{ route('clientes.create') }}">
            <i class="bi bi-plus-lg"></i> Novo cliente
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Documento</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clientes as $cliente)
                    <tr>
                        <td>{{ $cliente->id }}</td>
                        <td>{{ $cliente->nome }}</td>
                        <td>{{ $cliente->documento }}</td>
                        <td>{{ $cliente->email }}</td>
                        <td>{{ $cliente->telefone }}</td>
                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('clientes.show', $cliente) }}" aria-label="Visualizar {{ $cliente->nome }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a class="btn btn-primary btn-sm" href="{{ route('clientes.edit', $cliente) }}" aria-label="Editar {{ $cliente->nome }}">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" action="{{ route('clientes.destroy', $cliente) }}" onsubmit="return confirm('Deseja excluir este cliente?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit" aria-label="Excluir {{ $cliente->nome }}">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">Nenhum cliente cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div class="text-muted small">
            Mostrando {{ $clientes->firstItem() ?? 0 }} a {{ $clientes->lastItem() ?? 0 }} de {{ $clientes->total() }} resultados
        </div>

        {{ $clientes->links('pagination.produtos', ['ariaLabel' => 'Paginação de clientes']) }}
    </div>
@endsection
