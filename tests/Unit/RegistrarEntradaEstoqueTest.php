<?php

namespace Tests\Unit;

use App\Models\Categoria;
use App\Models\ItemCompra;
use App\Models\Produto;
use App\Services\RegistrarEntradaEstoque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;
use UnexpectedValueException;

class RegistrarEntradaEstoqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_incrementa_estoque_com_quantidade_inteira_do_item(): void
    {
        $produto = $this->criarProduto(7);
        $item = $this->criarItem($produto->id, 4);

        (new RegistrarEntradaEstoque)->registrar([$item], collect([$produto->id => $produto]));

        $this->assertDatabaseHas('produto', ['id' => $produto->id, 'quantidade_estoque' => 11]);
    }

    public function test_rejeita_item_nao_persistido(): void
    {
        $produto = $this->criarProduto(7);
        $item = new ItemCompra(['produto_id' => $produto->id, 'quantidade' => 4]);

        $this->expectException(LogicException::class);
        (new RegistrarEntradaEstoque)->registrar([$item], collect([$produto->id => $produto]));
    }

    public function test_rejeita_produto_ausente_da_colecao_bloqueada(): void
    {
        $item = $this->criarItem(999, 4);

        $this->expectException(LogicException::class);
        (new RegistrarEntradaEstoque)->registrar([$item], collect());
    }

    public function test_rejeita_quantidade_invalida_sem_alterar_estoque(): void
    {
        $produto = $this->criarProduto(7);
        $item = $this->criarItem($produto->id, 0);

        try {
            (new RegistrarEntradaEstoque)->registrar([$item], collect([$produto->id => $produto]));
            $this->fail('Quantidade zero deveria ser rejeitada.');
        } catch (UnexpectedValueException $exception) {
            $this->assertStringContainsString('inteiro positivo', $exception->getMessage());
        }

        $this->assertDatabaseHas('produto', ['id' => $produto->id, 'quantidade_estoque' => 7]);
    }

    public function test_rejeita_entrada_que_ultrapasse_limite_de_unsigned_integer(): void
    {
        $produto = $this->criarProduto(4_294_967_295);
        $item = $this->criarItem($produto->id, 1);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('excede o limite');

        (new RegistrarEntradaEstoque)->registrar([$item], collect([$produto->id => $produto]));
    }

    private function criarProduto(int $estoque): Produto
    {
        $categoria = Categoria::create(['descricao' => 'Estoque', 'margem_lucro' => '20.00']);

        return Produto::create([
            'descricao' => 'Produto de teste',
            'valor_compra' => '10.00',
            'valor_venda' => '12.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => $estoque,
        ]);
    }

    private function criarItem(int $produtoId, int $quantidade): ItemCompra
    {
        $item = new ItemCompra;
        $item->exists = true;
        $item->setRawAttributes([
            'id' => 1,
            'produto_id' => $produtoId,
            'quantidade' => $quantidade,
        ], true);

        return $item;
    }
}
