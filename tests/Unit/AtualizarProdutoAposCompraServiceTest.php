<?php

namespace Tests\Unit;

use App\Models\ItemCompra;
use App\Models\Produto;
use App\Services\AtualizarProdutoAposCompraService;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AtualizarProdutoAposCompraServiceTest extends TestCase
{
    public function test_calcula_valores_financeiros_com_precisao_decimal_sem_float(): void
    {
        $service = new AtualizarProdutoAposCompraService;

        $this->assertSame(
            ['valor_compra' => '100.00', 'valor_venda' => '130.00'],
            $service->calcularValoresFinanceiros('100.00', '30.00')
        );

        $this->assertSame(
            ['valor_compra' => '0.05', 'valor_venda' => '0.07'],
            $service->calcularValoresFinanceiros('0.05', '30.00')
        );

        $this->assertSame(
            ['valor_compra' => '25.50', 'valor_venda' => '25.50'],
            $service->calcularValoresFinanceiros('25.5', '0.00')
        );

        $this->assertSame(
            ['valor_compra' => '19.99', 'valor_venda' => '23.09'],
            $service->calcularValoresFinanceiros('19.99', '15.50')
        );

        $this->assertSame(
            ['valor_compra' => '25.00', 'valor_venda' => '30.00'],
            $service->calcularValoresFinanceiros(25, 20)
        );
    }

    #[DataProvider('valoresUnitariosInvalidosProvider')]
    public function test_rejeita_valor_unitario_invalido(string|int $valorInvalido): void
    {
        $service = new AtualizarProdutoAposCompraService;

        $this->expectException(InvalidArgumentException::class);

        $service->calcularValoresFinanceiros($valorInvalido, '20.00');
    }

    /**
     * @return array<string, array{0: string|int}>
     */
    public static function valoresUnitariosInvalidosProvider(): array
    {
        return [
            'zero inteiro' => [0],
            'zero decimal' => ['0.00'],
            'negativo' => ['-10.00'],
            'tres casas decimais' => ['10.123'],
            'texto nao numerico' => ['abc'],
            'vazio' => [''],
        ];
    }

    public function test_rejeita_margem_negativa_ou_com_mais_de_duas_casas(): void
    {
        $service = new AtualizarProdutoAposCompraService;

        try {
            $service->calcularValoresFinanceiros('10.00', '-5.00');
            $this->fail('Margem negativa deveria lançar InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('margem de lucro', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $service->calcularValoresFinanceiros('10.00', '10.555');
    }

    public function test_rejeita_item_de_compra_nao_persistido(): void
    {
        $service = new AtualizarProdutoAposCompraService;
        $itemNaoPersistido = new ItemCompra([
            'produto_id' => 1,
            'quantidade' => 2,
            'valor_unitario' => '15.00',
            'valor_total' => '30.00',
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('item de compra persistido');

        $service->atualizarPorItem($itemNaoPersistido);
    }

    public function test_rejeita_produto_divergente_do_item_de_compra(): void
    {
        $service = new AtualizarProdutoAposCompraService;

        $item = new ItemCompra;
        $item->exists = true;
        $item->produto_id = 10;
        $item->valor_unitario = '15.00';

        $produtoOutro = new Produto;
        $produtoOutro->id = 20;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('não corresponde ao item da compra');

        $service->atualizarPorItem($item, $produtoOutro);
    }
}
