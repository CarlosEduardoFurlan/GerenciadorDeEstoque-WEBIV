@extends('template')

@section('conteudo')
    <h1 class="h3 mb-4">Nova compra</h1>

    <form method="POST" action="{{ route('compras.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="documento">Documento</label><input class="form-control @error('documento') is-invalid @enderror" id="documento" name="documento" value="{{ old('documento') }}">@error('documento')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="fornecedor_id">Fornecedor</label><select class="form-select @error('fornecedor_id') is-invalid @enderror" id="fornecedor_id" name="fornecedor_id"><option value="">Selecione</option>@foreach($fornecedores as $fornecedor)<option value="{{ $fornecedor->id }}" @selected(old('fornecedor_id') == $fornecedor->id)>{{ $fornecedor->nome }}</option>@endforeach</select>@error('fornecedor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="data">Data</label><input class="form-control @error('data') is-invalid @enderror" id="data" type="date" name="data" value="{{ old('data', now()->toDateString()) }}">@error('data')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="forma_pagamento_id">Forma de pagamento</label><select class="form-select @error('forma_pagamento_id') is-invalid @enderror" id="forma_pagamento_id" name="forma_pagamento_id"><option value="">Selecione</option>@foreach($formasPagamento as $forma)<option value="{{ $forma->id }}" @selected(old('forma_pagamento_id') == $forma->id)>{{ $forma->descricao }} ({{ $forma->numero_parcelas }} parcelas)</option>@endforeach</select>@error('forma_pagamento_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>

        <h2 class="h5 mt-4">Itens da compra</h2>
        <p class="text-muted">Uma linha por produto. As parcelas são calculadas sobre o valor total da compra.</p>
        <div id="itens-compra">
            @foreach(old('itens', $itens) as $indice => $item)
                <div class="row g-3 mb-2 item-compra">
                    <div class="col-md-5"><label class="form-label">Produto</label><select class="form-select produto-compra" name="itens[{{ $indice }}][produto_id]"><option value="">Selecione</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" data-valor-compra="{{ $produto->valor_compra }}" @selected(($item['produto_id'] ?? '') == $produto->id)>{{ $produto->descricao }} (estoque: {{ $produto->quantidade_estoque }})</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Quantidade</label><input class="form-control" type="number" min="1" name="itens[{{ $indice }}][quantidade]" value="{{ $item['quantidade'] ?? '' }}"></div>
                    <div class="col-md-3"><label class="form-label">Valor unitário</label><input class="form-control" type="number" min="0.01" step="0.01" name="itens[{{ $indice }}][valor_unitario]" value="{{ $item['valor_unitario'] ?? '' }}"></div>
                </div>
            @endforeach
        </div>

        @error('itens')<div class="text-danger small mb-3">{{ $message }}</div>@enderror
        <button class="btn btn-outline-primary mb-3" id="adicionar-item" type="button">Adicionar produto</button>
        <div></div>
        <button class="btn btn-primary" type="submit">Registrar compra</button>
        <a class="btn btn-outline-secondary" href="{{ route('compras.index') }}">Cancelar</a>
    </form>

    <script>
        (() => {
            const container = document.getElementById('itens-compra');
            const adicionar = document.getElementById('adicionar-item');

            container.addEventListener('change', (event) => {
                if (!event.target.matches('.produto-compra')) return;

                const valorCompra = event.target.selectedOptions[0]?.dataset.valorCompra || '';
                const campoValor = event.target.closest('.item-compra').querySelector('input[name$="[valor_unitario]"]');
                campoValor.value = valorCompra;
            });

            function atualizarLinhas() {
                const linhas = [...container.querySelectorAll('.item-compra')];

                linhas.forEach((linha, indice) => {
                    linha.querySelectorAll('input[name], select[name]').forEach((campo) => {
                        campo.name = campo.name.replace(/itens\[\d+\]/, `itens[${indice}]`);
                    });

                    let remover = linha.querySelector('.remover-item');
                    if (!remover) {
                        const coluna = document.createElement('div');
                        coluna.className = 'col-md-1 d-flex align-items-end';
                        remover = document.createElement('button');
                        remover.className = 'btn btn-outline-danger remover-item';
                        remover.type = 'button';
                        remover.textContent = 'Remover';
                        coluna.appendChild(remover);
                        linha.appendChild(coluna);
                    }

                    remover.disabled = linhas.length === 1;
                });
            }

            adicionar.addEventListener('click', () => {
                const novaLinha = container.querySelector('.item-compra').cloneNode(true);
                novaLinha.querySelectorAll('input, select').forEach((campo) => { campo.value = ''; });
                container.appendChild(novaLinha);
                atualizarLinhas();
            });

            container.addEventListener('click', (evento) => {
                if (evento.target.closest('.remover-item') && container.querySelectorAll('.item-compra').length > 1) {
                    evento.target.closest('.item-compra').remove();
                    atualizarLinhas();
                }
            });

            atualizarLinhas();
        })();
    </script>
@endsection
