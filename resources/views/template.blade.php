<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema de Compras e Vendas</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" defer></script>
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">Sistema de Compras e Vendas</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPrincipal" aria-controls="navbarPrincipal" aria-expanded="false" aria-label="Alternar navegação">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarPrincipal">
                @auth
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('categorias.index') }}">Categorias</a>
                    </li>
                    @if (Route::has('produtos.index'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('produtos.index') }}">Produtos</a>
                        </li>
            <li class="nav-item">
                <a class="nav-link" href="{{ route('compras.index') }}">Compras</a>
            </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('contas-pagar.index') }}">Contas a pagar</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('contas-receber.index') }}">Contas a receber</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ url('fornecedor/listar') }}">Fornecedores</a>
                    </li>
                    @if (Route::has('clientes.index'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('clientes.index') }}">Clientes</a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('vendas.index') }}">Vendas</a>
                    </li>
                    @if (Route::has('formas-pagamento.index'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('formas-pagamento.index') }}">Formas de Pagamento</a>
                        </li>
                    @endif
                </ul>
                <span class="navbar-text me-3">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
                </form>
                @else
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="{{ route('login') }}">Entrar</a>
                    <a class="nav-link" href="{{ route('register') }}">Criar conta</a>
                </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
        @endif

        <div class="bg-body-tertiary p-4 p-md-5 rounded">
            @yield('conteudo')
        </div>
    </main>
</body>
</html>
