<div class="mb-3">
    <label for="descricao" class="form-label">Descrição</label>
    <input
        id="descricao"
        name="descricao"
        type="text"
        maxlength="255"
        required
        value="{{ old('descricao', $produto->descricao) }}"
        class="form-control @error('descricao') is-invalid @enderror"
    >
    @error('descricao')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="categoria_id" class="form-label">Categoria</label>
    <select
        id="categoria_id"
        name="categoria_id"
        required
        class="form-select @error('categoria_id') is-invalid @enderror"
    >
        <option value="">Selecione uma categoria</option>
        @foreach ($categorias as $categoria)
            <option
                value="{{ $categoria->id }}"
                data-margem="{{ $categoria->margem_lucro }}"
                @selected((string) old('categoria_id', $produto->categoria_id) === (string) $categoria->id)
            >
                {{ $categoria->descricao }} (margem: {{ number_format((float) $categoria->margem_lucro, 2, ',', '.') }}%)
            </option>
        @endforeach
    </select>
    @error('categoria_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="valor_compra" class="form-label">Valor de compra (R$)</label>
        <input
            id="valor_compra"
            name="valor_compra"
            type="number"
            min="0.01"
            max="9999999999.99"
            step="0.01"
            required
            value="{{ old('valor_compra', $produto->valor_compra) }}"
            class="form-control @error('valor_compra') is-invalid @enderror"
        >
        @error('valor_compra')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="valor_venda" class="form-label">Valor de venda (R$)</label>
        <div class="input-group">
            <input
                id="valor_venda"
                name="valor_venda"
                type="number"
                min="0.01"
                max="9999999999.99"
                step="0.01"
                required
                value="{{ old('valor_venda', $produto->valor_venda) }}"
                class="form-control @error('valor_venda') is-invalid @enderror"
            >
            <button
                type="button"
                id="btn-calcular-venda"
                class="btn btn-outline-secondary"
                title="Calcular valor de venda pela margem da categoria"
            >
                Calcular
            </button>
            @error('valor_venda')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div id="sugestao-valor-venda" class="form-text">
            O valor de venda pode ser calculado automaticamente pela margem de lucro da categoria selecionada.
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <label for="quantidade_estoque" class="form-label">Quantidade em estoque</label>
        <input
            id="quantidade_estoque"
            name="quantidade_estoque"
            type="number"
            min="0"
            step="1"
            required
            value="{{ old('quantidade_estoque', $produto->quantidade_estoque ?? 0) }}"
            class="form-control @error('quantidade_estoque') is-invalid @enderror"
        >
        @error('quantidade_estoque')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label for="arquivo" class="form-label">Arquivo do produto (opcional)</label>
    <input
        id="arquivo"
        name="arquivo"
        type="file"
        accept=".jpg,.jpeg,.png,.webp,.pdf"
        class="form-control @error('arquivo') is-invalid @enderror"
    >
    @error('arquivo')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text">Formatos aceitos: JPG, JPEG, PNG, WEBP ou PDF (tamanho máximo: 2 MB).</div>
</div>

@if ($produto->exists && $produto->possuiArquivo())
    <div class="card mb-3">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                @if ($produto->arquivoEhImagem())
                    <img
                        src="{{ route('produtos.arquivo', $produto) }}"
                        alt="Arquivo atual de {{ $produto->descricao }}"
                        class="img-thumbnail"
                        style="max-width: 96px; max-height: 96px; object-fit: cover;"
                    >
                @else
                    <i class="bi bi-file-earmark-pdf fs-2 text-danger"></i>
                @endif
                <div>
                    <div class="fw-semibold">Arquivo atual anexado</div>
                    <a href="{{ route('produtos.arquivo', $produto) }}" target="_blank" rel="noopener noreferrer">
                        {{ $produto->nomeArquivo() }}
                    </a>
                </div>
            </div>

            <div class="form-check">
                <input
                    id="remover_arquivo"
                    name="remover_arquivo"
                    type="checkbox"
                    value="1"
                    @checked(old('remover_arquivo'))
                    class="form-check-input @error('remover_arquivo') is-invalid @enderror"
                >
                <label for="remover_arquivo" class="form-check-label text-danger">Remover arquivo atual</label>
                @error('remover_arquivo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectCategoria = document.getElementById('categoria_id');
        const inputCompra = document.getElementById('valor_compra');
        const inputVenda = document.getElementById('valor_venda');
        const botaoCalcular = document.getElementById('btn-calcular-venda');
        const textoSugestao = document.getElementById('sugestao-valor-venda');

        if (!selectCategoria || !inputCompra || !inputVenda || !textoSugestao) {
            return;
        }

        const paraCentavos = function (valor) {
            const normalizado = String(valor || '').trim().replace(',', '.');
            if (!/^\d+(\.\d{1,2})?$/.test(normalizado)) {
                return null;
            }
            const partes = normalizado.split('.');
            const inteiro = parseInt(partes[0], 10);
            const fracao = parseInt((partes[1] || '').padEnd(2, '0'), 10);
            return inteiro * 100 + fracao;
        };

        const calcularSugestao = function () {
            const opcao = selectCategoria.options[selectCategoria.selectedIndex];
            const margemTexto = opcao ? opcao.getAttribute('data-margem') : null;
            const custoCentavos = paraCentavos(inputCompra.value);
            const margemCentavos = paraCentavos(margemTexto);

            if (custoCentavos === null || custoCentavos <= 0 || margemCentavos === null) {
                return null;
            }

            const vendaCentavos = Math.floor((custoCentavos * (10000 + margemCentavos) + 5000) / 10000);
            const valorFormatado = (vendaCentavos / 100).toFixed(2);

            return {
                valor: valorFormatado,
                margem: (margemCentavos / 100).toFixed(2).replace('.', ','),
                valorBr: valorFormatado.replace('.', ','),
            };
        };

        const atualizarSugestao = function (preencherCampo) {
            const sugestao = calcularSugestao();

            if (!sugestao) {
                textoSugestao.textContent = 'O valor de venda pode ser calculado automaticamente pela margem de lucro da categoria selecionada.';
                return;
            }

            textoSugestao.textContent = 'Preço sugerido pela margem da categoria (' + sugestao.margem + '%): R$ ' + sugestao.valorBr + '.';

            if (preencherCampo) {
                inputVenda.value = sugestao.valor;
            }
        };

        selectCategoria.addEventListener('change', function () {
            atualizarSugestao(true);
        });

        inputCompra.addEventListener('input', function () {
            atualizarSugestao(true);
        });

        if (botaoCalcular) {
            botaoCalcular.addEventListener('click', function () {
                atualizarSugestao(true);
            });
        }

        atualizarSugestao(false);
    });
</script>
