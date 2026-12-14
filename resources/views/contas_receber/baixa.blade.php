@extends('template')

@section('conteudo')
    <h1 class="h3 mb-4">Dar baixa na conta a receber</h1>

    <dl class="row">
        <dt class="col-sm-3">Documento</dt><dd class="col-sm-9">{{ $conta->documento }}</dd>
        <dt class="col-sm-3">Cliente</dt><dd class="col-sm-9">{{ $conta->cliente->nome }}</dd>
        <dt class="col-sm-3">Venda</dt><dd class="col-sm-9"><a href="{{ route('vendas.show', $conta->venda) }}">{{ $conta->venda->documento }}</a></dd>
        <dt class="col-sm-3">Vencimento</dt><dd class="col-sm-9">{{ $conta->data_vencimento->format('d/m/Y') }}</dd>
        <dt class="col-sm-3">Valor</dt><dd class="col-sm-9">R$ {{ number_format((float) $conta->valor, 2, ',', '.') }}</dd>
    </dl>

    <form method="POST" action="{{ route('contas-receber.baixa', $conta) }}">
        @csrf
        @method('PATCH')

        @php($dataPagamento = old('data_pagamento', $hoje))
        <div class="mb-3 col-sm-6 col-lg-4">
            <label for="data_pagamento" class="form-label">Data de recebimento</label>
            <input type="date" id="data_pagamento" name="data_pagamento" required max="{{ $hoje }}"
                value="{{ is_string($dataPagamento) ? $dataPagamento : '' }}"
                class="form-control @error('data_pagamento') is-invalid @enderror"
                @error('data_pagamento') aria-invalid="true" aria-describedby="data_pagamento_erro" @enderror>
            @error('data_pagamento')
                <div id="data_pagamento_erro" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary">Confirmar baixa</button>
        <a href="{{ route('contas-receber.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
