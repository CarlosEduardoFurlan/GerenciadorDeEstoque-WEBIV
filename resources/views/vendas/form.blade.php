@extends('template')

@section('conteudo')
    <h1 class="h3 mb-4">Nova venda</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1">Corrija os campos indicados para registrar a venda.</p>
            <ul class="mb-0">
                @foreach (array_unique($errors->all()) as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $valorAnterior = fn (string $campo, string $padrao = '') => is_scalar(old($campo, $padrao))
            ? old($campo, $padrao)
            : $padrao;
    @endphp

    <form method="POST" action="{{ route('vendas.store') }}">
        @csrf
        <input type="hidden" name="chave_registro" value="{{ $chaveRegistro }}">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="documento">Documento</label>
                <input class="form-control @error('documento') is-invalid @enderror" id="documento"
                    type="text" name="documento" maxlength="255" value="{{ $valorAnterior('documento') }}" required>
                @error('documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="data">Data da venda</label>
                <input class="form-control @error('data') is-invalid @enderror" id="data"
                    type="date" name="data" value="{{ $valorAnterior('data', today()->toDateString()) }}" required>
                @error('data')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cliente_id">Cliente</label>
                <select class="form-select @error('cliente_id') is-invalid @enderror" id="cliente_id" name="cliente_id" required>
                    <option value="">Selecione</option>
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected($valorAnterior('cliente_id') == $cliente->id)>
                            {{ $cliente->nome }} ({{ $cliente->documento }})
                        </option>
                    @endforeach
                </select>
                @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="forma_pagamento_id">Forma de pagamento</label>
                <select class="form-select @error('forma_pagamento_id') is-invalid @enderror"
                    id="forma_pagamento_id" name="forma_pagamento_id" required>
                    <option value="">Selecione</option>
                    @foreach ($formasPagamento as $forma)
                        <option value="{{ $forma->id }}" @selected($valorAnterior('forma_pagamento_id') == $forma->id)>
                            {{ $forma->descricao }} ({{ trans_choice('{1} :count parcela|[2,*] :count parcelas', $forma->numero_parcelas) }})
                        </option>
                    @endforeach
                </select>
                @error('forma_pagamento_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <h2 class="h5 mt-4">Itens da venda</h2>
        <div id="itens-venda">
            @foreach ($itens as $indice => $item)
                @include('vendas._item', ['indice' => $indice, 'item' => $item])
            @endforeach
        </div>

        <template id="modelo-item-venda">
            @include('vendas._item', ['indice' => '__indice__', 'item' => []])
        </template>

        <button class="btn btn-outline-primary" id="adicionar-item" type="button">Adicionar produto</button>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Registrar venda</button>
            <a class="btn btn-outline-secondary" href="{{ route('vendas.index') }}">Cancelar</a>
        </div>
    </form>

    <script>
        (() => {
            const itens = document.getElementById('itens-venda');
            const modelo = document.getElementById('modelo-item-venda');
            const adicionar = document.getElementById('adicionar-item');
            let proximoIndice = 0;

            function atualizarBotoesRemover() {
                const botoes = itens.querySelectorAll('[data-remover-item]');
                botoes.forEach(botao => botao.disabled = botoes.length === 1);
            }

            adicionar.addEventListener('click', () => {
                while (document.getElementById('produto-' + proximoIndice)) {
                    proximoIndice++;
                }

                const item = modelo.content.cloneNode(true);
                for (const atributo of ['id', 'name', 'for']) {
                    item.querySelectorAll('[' + atributo + ']').forEach(campo => {
                        campo.setAttribute(atributo, campo.getAttribute(atributo).replace('__indice__', proximoIndice));
                    });
                }

                const produto = item.querySelector('select');
                itens.appendChild(item);
                proximoIndice++;
                atualizarBotoesRemover();
                produto.focus();
            });

            itens.addEventListener('click', evento => {
                const botao = evento.target.closest('[data-remover-item]');
                if (!botao || botao.disabled) {
                    return;
                }

                botao.closest('[data-item-venda]').remove();
                atualizarBotoesRemover();
                adicionar.focus();
            });

            atualizarBotoesRemover();
        })();
    </script>
@endsection
