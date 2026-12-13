<?php

namespace App\Mail;

use App\Models\ContaReceber;
use App\Models\ItemVenda;
use App\Models\Venda;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VendaRegistrada extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    private readonly array $dados;

    public function __construct(Venda $venda)
    {
        $venda->load(['cliente', 'formaPagamento', 'itens.produto', 'contasReceber']);

        $this->dados = [
            'documento' => $venda->documento,
            'data' => $venda->data->format('d/m/Y'),
            'cliente' => $venda->cliente->nome,
            'formaPagamento' => $venda->formaPagamento->descricao,
            'total' => $venda->valor,
            'itens' => $venda->itens->map(fn (ItemVenda $item): array => [
                'produto' => $item->produto->descricao,
                'quantidade' => $item->quantidade,
                'valor_unitario' => $item->valor_unitario,
                'valor_total' => $item->valor_total,
            ])->all(),
            'parcelas' => $venda->contasReceber->map(fn (ContaReceber $conta): array => [
                'vencimento' => $conta->data_vencimento->format('d/m/Y'),
                'valor' => $conta->valor,
            ])->all(),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Confirmação da venda {$this->dados['documento']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.venda-registrada', with: $this->dados);
    }
}
