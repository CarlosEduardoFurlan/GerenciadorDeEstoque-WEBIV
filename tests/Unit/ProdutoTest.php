<?php

namespace Tests\Unit;

use App\Models\Produto;
use PHPUnit\Framework\TestCase;

class ProdutoTest extends TestCase
{
    public function test_calcula_valor_de_venda_pela_margem_sem_float(): void
    {
        $this->assertSame('130.00', Produto::calcularValorVendaPorMargem('100.00', '30.00'));
        $this->assertSame('0.07', Produto::calcularValorVendaPorMargem('0.05', '30.00'));
        $this->assertSame('49.99', Produto::calcularValorVendaPorMargem('49.99', '0.00'));
        $this->assertSame('23.09', Produto::calcularValorVendaPorMargem('19.99', '15.50'));
    }

    public function test_helpers_de_arquivo_identificam_presenca_nome_e_tipo_de_imagem(): void
    {
        $semArquivo = new Produto(['arquivo' => null]);
        $this->assertFalse($semArquivo->possuiArquivo());
        $this->assertFalse($semArquivo->arquivoEhImagem());
        $this->assertNull($semArquivo->nomeArquivo());

        $imagem = new Produto(['arquivo' => 'produtos/foto-cafe.PNG']);
        $this->assertTrue($imagem->possuiArquivo());
        $this->assertTrue($imagem->arquivoEhImagem());
        $this->assertSame('foto-cafe.PNG', $imagem->nomeArquivo());

        $pdf = new Produto(['arquivo' => 'produtos/ficha-tecnica.pdf']);
        $this->assertTrue($pdf->possuiArquivo());
        $this->assertFalse($pdf->arquivoEhImagem());
        $this->assertSame('ficha-tecnica.pdf', $pdf->nomeArquivo());
    }

    public function test_configuracao_do_model_produto(): void
    {
        $produto = new Produto;

        $this->assertSame('produto', $produto->getTable());
        $this->assertSame([
            'descricao',
            'valor_compra',
            'valor_venda',
            'categoria_id',
            'quantidade_estoque',
            'arquivo',
        ], $produto->getFillable());
    }
}
