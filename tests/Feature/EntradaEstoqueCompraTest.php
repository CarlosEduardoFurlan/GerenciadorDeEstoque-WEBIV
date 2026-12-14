<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\User;
use App\Services\RegistrarCompraService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EntradaEstoqueCompraTest extends TestCase
{
    use RefreshDatabase;

    public function test_compra_nova_acrescenta_quantidade_ao_estoque_do_produto(): void
    {
        $this->actingAs(User::factory()->create());
        $fornecedor = $this->criarFornecedor();
        $produto = $this->criarProduto('Café', 5);
        $forma = $this->criarFormaPagamento();

        $this->post('/compras', $this->dadosCompra($fornecedor, $forma, [
            ['produto_id' => $produto->id, 'quantidade' => 8, 'valor_unitario' => '12.50'],
        ]))->assertRedirect(route('compras.index'));

        $this->assertDatabaseHas('produto', ['id' => $produto->id, 'quantidade_estoque' => 13]);
    }

    public function test_atualiza_apenas_produtos_incluidos_na_compra(): void
    {
        $this->actingAs(User::factory()->create());
        $fornecedor = $this->criarFornecedor();
        $produto1 = $this->criarProduto('Produto A', 5);
        $produto2 = $this->criarProduto('Produto B', 12);
        $naoComprado = $this->criarProduto('Produto C', 9);
        $forma = $this->criarFormaPagamento(2);

        $this->post('/compras', $this->dadosCompra($fornecedor, $forma, [
            ['produto_id' => $produto1->id, 'quantidade' => 3, 'valor_unitario' => '10.00'],
            ['produto_id' => $produto2->id, 'quantidade' => 6, 'valor_unitario' => '15.00'],
        ]))->assertRedirect(route('compras.index'));

        $this->assertDatabaseHas('produto', ['id' => $produto1->id, 'quantidade_estoque' => 8]);
        $this->assertDatabaseHas('produto', ['id' => $produto2->id, 'quantidade_estoque' => 18]);
        $this->assertDatabaseHas('produto', ['id' => $naoComprado->id, 'quantidade_estoque' => 9]);
    }

    public function test_compra_com_produto_repetido_e_rejeitada_sem_alterar_estoque(): void
    {
        $this->actingAs(User::factory()->create());
        $fornecedor = $this->criarFornecedor();
        $produto = $this->criarProduto('Produto repetido', 5);
        $forma = $this->criarFormaPagamento(2);

        $this->from('/compras/nova')
            ->post('/compras', $this->dadosCompra($fornecedor, $forma, [
                ['produto_id' => $produto->id, 'quantidade' => 3, 'valor_unitario' => '10.00'],
                ['produto_id' => $produto->id, 'quantidade' => 4, 'valor_unitario' => '10.00'],
            ]))
            ->assertRedirect('/compras/nova')
            ->assertSessionHasErrors('itens.1.produto_id');

        $this->assertDatabaseCount('compra', 0);
        $this->assertDatabaseHas('produto', ['id' => $produto->id, 'quantidade_estoque' => 5]);
    }

    public function test_falha_apos_incremento_parcial_reverte_compra_custo_estoque_e_contas_a_pagar(): void
    {
        $fornecedor = $this->criarFornecedor();
        $produto1 = $this->criarProduto('Produto antes da falha', 5);
        $produto2 = $this->criarProduto('Produto que falha', 12);
        $forma = $this->criarFormaPagamento(2);
        DB::unprepared("CREATE TRIGGER falhar_atualizacao_estoque BEFORE UPDATE OF quantidade_estoque ON produto WHEN OLD.id = {$produto2->id} BEGIN SELECT RAISE(ABORT, 'falha simulada'); END");

        try {
            app(RegistrarCompraService::class)->executar($this->dadosCompra($fornecedor, $forma, [
                ['produto_id' => $produto1->id, 'quantidade' => 8, 'valor_unitario' => '12.50'],
                ['produto_id' => $produto2->id, 'quantidade' => 3, 'valor_unitario' => '15.00'],
            ]));
            $this->fail('A falha da entrada deveria propagar para a compra.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('falha simulada', $exception->getMessage());
        }

        $this->assertDatabaseCount('compra', 0);
        $this->assertDatabaseCount('item_compra', 0);
        $this->assertDatabaseCount('conta_pagar', 0);
        $this->assertDatabaseHas('produto', [
            'id' => $produto1->id,
            'valor_compra' => '10.00',
            'quantidade_estoque' => 5,
        ]);
        $this->assertDatabaseHas('produto', [
            'id' => $produto2->id,
            'valor_compra' => '10.00',
            'quantidade_estoque' => 12,
        ]);
    }

    private function criarFornecedor(): Fornecedor
    {
        return Fornecedor::create([
            'nome' => 'Fornecedor Teste',
            'documento' => '12.345.678/0001-90',
            'email' => 'fornecedor@teste.com',
            'endereco' => 'Rua Teste, 1',
            'telefone' => '(65) 99999-0000',
        ]);
    }

    private function criarProduto(string $descricao, int $estoque): Produto
    {
        $categoria = Categoria::firstOrCreate(
            ['descricao' => 'Categoria Teste'],
            ['margem_lucro' => '20.00'],
        );

        return Produto::create([
            'descricao' => $descricao,
            'valor_compra' => '10.00',
            'valor_venda' => '12.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => $estoque,
        ]);
    }

    private function criarFormaPagamento(int $parcelas = 1): FormaPagamento
    {
        $forma = FormaPagamento::create([
            'descricao' => 'À vista',
            'numero_parcelas' => $parcelas,
        ]);

        $percentual = number_format(100 / $parcelas, 2, '.', '');
        for ($indice = 0; $indice < $parcelas; $indice++) {
            $forma->itens()->create(['porcentagem' => $percentual, 'dia' => 30 * ($indice + 1)]);
        }

        return $forma;
    }

    /** @param list<array{produto_id: int, quantidade: int, valor_unitario: string}> $itens */
    private function dadosCompra(Fornecedor $fornecedor, FormaPagamento $forma, array $itens): array
    {
        return [
            'documento' => 'NF-ENTRADA-1',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-07',
            'forma_pagamento_id' => $forma->id,
            'itens' => $itens,
        ];
    }
}
