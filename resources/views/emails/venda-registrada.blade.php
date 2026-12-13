<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Confirmação da venda {{ $documento }}</title>
</head>
<body>
    <h1>Confirmação da venda {{ $documento }}</h1>
    <p>Olá, {{ $cliente }}.</p>
    <p>Data da venda: {{ $data }}<br>Forma de pagamento: {{ $formaPagamento }}</p>

    <h2>Itens da venda</h2>
    <table cellpadding="6" cellspacing="0">
        <thead>
            <tr><th scope="col">Produto</th><th scope="col">Quantidade</th><th scope="col">Valor unitário</th><th scope="col">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($itens as $item)
                <tr>
                    <td>{{ $item['produto'] }}</td>
                    <td>{{ $item['quantidade'] }}</td>
                    <td>R$ {{ number_format($item['valor_unitario'], 2, ',', '.') }}</td>
                    <td>R$ {{ number_format($item['valor_total'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p><strong>Total da venda: R$ {{ number_format($total, 2, ',', '.') }}</strong></p>

    <h2>Parcelas</h2>
    <table cellpadding="6" cellspacing="0">
        <thead>
            <tr><th scope="col">Parcela</th><th scope="col">Vencimento</th><th scope="col">Valor</th></tr>
        </thead>
        <tbody>
            @foreach ($parcelas as $parcela)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $parcela['vencimento'] }}</td>
                    <td>R$ {{ number_format($parcela['valor'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
