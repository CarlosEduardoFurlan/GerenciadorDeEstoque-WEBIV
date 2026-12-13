@php
    $produtoSelecionado = is_scalar($item['produto_id'] ?? null) ? $item['produto_id'] : '';
    $quantidade = is_scalar($item['quantidade'] ?? null) ? $item['quantidade'] : '';
@endphp

<div class="row g-2 align-items-start mb-3" data-item-venda>
    <div class="col-md">
        <label class="form-label" for="produto-{{ $indice }}">Produto</label>
        <select class="form-select @error('itens.'.$indice.'.produto_id') is-invalid @enderror"
            id="produto-{{ $indice }}" name="itens[{{ $indice }}][produto_id]" required>
            <option value="">Selecione</option>
            @foreach ($produtos as $produto)
                <option value="{{ $produto->id }}" @selected($produtoSelecionado == $produto->id)>
                    {{ $produto->descricao }} · R$ {{ number_format($produto->valor_venda, 2, ',', '.') }} · Estoque {{ $produto->quantidade_estoque }}
                </option>
            @endforeach
        </select>
        @error('itens.'.$indice.'.produto_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-7 col-md-3">
        <label class="form-label" for="quantidade-{{ $indice }}">Quantidade</label>
        <input class="form-control @error('itens.'.$indice.'.quantidade') is-invalid @enderror"
            id="quantidade-{{ $indice }}" type="number" name="itens[{{ $indice }}][quantidade]"
            min="1" max="4294967295" step="1" value="{{ $quantidade }}" required>
        @error('itens.'.$indice.'.quantidade')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-danger mt-4" type="button" data-remover-item>Remover</button>
    </div>
</div>
