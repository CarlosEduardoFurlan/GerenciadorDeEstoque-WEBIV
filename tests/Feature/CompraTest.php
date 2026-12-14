<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\ContaPagar;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraTest extends TestCase
{
    use RefreshDatabase;

    private function criarFornecedor(array $overrides = []): Fornecedor
    {
        return Fornecedor::create(array_merge([
            'nome' => 'Fornecedor Principal',
            'documento' => '12.345.678/0001-90',
            'email' => 'fornecedor@teste.com',
            'endereco' => 'Rua das Compras, 10',
            'telefone' => '(65) 99999-0000',
        ], $overrides));
    }

    private function criarProduto(Categoria $categoria, array $overrides = []): Produto
    {
        return Produto::create(array_merge([
            'descricao' => 'Produto de Compra',
            'valor_compra' => '10.00',
            'valor_venda' => '15.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 5,
            'arquivo' => null,
        ], $overrides));
    }

    private function criarFormaPagamento(array $itens = []): FormaPagamento
    {
        if ($itens !== [] && isset($itens['porcentagem'])) {
            $itens = [$itens];
        }

        $forma = FormaPagamento::create([
            'descricao' => '30/60 dias',
            'numero_parcelas' => count($itens ?: [1, 2]),
        ]);

        $forma->itens()->createMany($itens ?: [
            ['porcentagem' => '50.00', 'dia' => 30],
            ['porcentagem' => '50.00', 'dia' => 60],
        ]);

        return $forma->load('itens');
    }

    public function test_formulario_de_compra_disponibiliza_o_preco_atual_do_produto_para_preencher_o_valor_unitario(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::create(['descricao' => 'Matéria-prima', 'margem_lucro' => '20.00']);
        $produto = $this->criarProduto($categoria, ['descricao' => 'Café', 'valor_compra' => '12.35']);

        $this->actingAs($user)->get('/compras/nova')
            ->assertOk()
            ->assertSee('data-valor-compra="12.35"', false)
            ->assertSee("addEventListener('change'", false);
    }

    public function test_rotas_de_compras_exigem_autenticacao(): void
    {
        $this->get('/compras')->assertRedirect('/login');
        $this->get('/compras/nova')->assertRedirect('/login');
        $this->post('/compras')->assertRedirect('/login');
        $this->get('/compras/1')->assertRedirect('/login');
    }

    public function test_registra_compra_atualiza_produtos_e_gera_contas_a_pagar(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $categoria = Categoria::create(['descricao' => 'Matéria-prima', 'margem_lucro' => '20.00']);
        $produto1 = $this->criarProduto($categoria, ['descricao' => 'Café', 'quantidade_estoque' => 5]);
        $produto2 = $this->criarProduto($categoria, ['descricao' => 'Açúcar', 'quantidade_estoque' => 3]);
        $forma = $this->criarFormaPagamento();

        $response = $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-1001',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-01',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto1->id, 'quantidade' => 10, 'valor_unitario' => '12.50'],
                ['produto_id' => $produto2->id, 'quantidade' => 4, 'valor_unitario' => '8.75'],
            ],
        ]);

        $response->assertRedirect(route('compras.index'));
        $response->assertSessionHas('success', 'Compra registrada com sucesso.');
        $this->assertDatabaseHas('compra', ['documento' => 'NF-1001', 'valor' => '160.00']);
        $this->assertDatabaseCount('item_compra', 2);
        $this->assertDatabaseHas('produto', ['id' => $produto1->id, 'valor_compra' => '12.50', 'quantidade_estoque' => 15]);
        $this->assertDatabaseHas('produto', ['id' => $produto2->id, 'valor_compra' => '8.75', 'quantidade_estoque' => 7]);
        $this->assertDatabaseCount('conta_pagar', 2);
        $this->assertSame(
            ['2026-12-31', '2027-01-30'],
            ContaPagar::query()->orderBy('data_vencimento')->pluck('data_vencimento')->map->format('Y-m-d')->all()
        );
        $this->assertSame(['80.00', '80.00'], ContaPagar::query()->orderBy('data_vencimento')->pluck('valor')->all());
    }

    public function test_compra_invalida_nao_altera_produtos_nem_cria_registros(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $categoria = Categoria::create(['descricao' => 'Insumos', 'margem_lucro' => '20.00']);
        $produto = $this->criarProduto($categoria, ['quantidade_estoque' => 5]);
        $forma = $this->criarFormaPagamento();

        $this->actingAs($user)
            ->from('/compras/nova')
            ->post('/compras', [
                'documento' => 'NF-INVALIDA',
                'fornecedor_id' => $fornecedor->id,
                'data' => '2026-12-01',
                'forma_pagamento_id' => $forma->id,
                'itens' => [
                    ['produto_id' => $produto->id, 'quantidade' => 0, 'valor_unitario' => '-1.00'],
                    ['produto_id' => $produto->id, 'quantidade' => 2, 'valor_unitario' => '8.00'],
                ],
            ])
            ->assertRedirect('/compras/nova')
            ->assertSessionHasErrors(['itens.0.quantidade', 'itens.0.valor_unitario', 'itens.0.produto_id', 'itens.1.produto_id']);

        $this->assertDatabaseCount('compra', 0);
        $this->assertDatabaseCount('item_compra', 0);
        $this->assertDatabaseCount('conta_pagar', 0);
        $this->assertDatabaseHas('produto', ['id' => $produto->id, 'quantidade_estoque' => 5, 'valor_compra' => '10.00']);
    }

    public function test_listagem_de_compras_e_detalhes_sao_paginados(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $categoria = Categoria::create(['descricao' => 'Produtos', 'margem_lucro' => '10.00']);
        $produto = $this->criarProduto($categoria);
        $forma = $this->criarFormaPagamento(['porcentagem' => '100.00', 'dia' => 30]);

        foreach (range(1, 11) as $numero) {
            $this->actingAs($user)->post('/compras', [
                'documento' => "NF-{$numero}",
                'fornecedor_id' => $fornecedor->id,
                'data' => '2026-12-01',
                'forma_pagamento_id' => $forma->id,
                'itens' => [['produto_id' => $produto->id, 'quantidade' => 1, 'valor_unitario' => '10.00']],
            ])->assertRedirect();
        }

        $pagina = $this->actingAs($user)->get('/compras');
        $pagina->assertOk();
        $pagina->assertViewHas('compras', fn ($compras) => $compras->count() === 10 && $compras->total() === 11);
        $pagina->assertSee('Mostrando 1 a 10 de 11 resultados');

        $compra = Compra::firstOrFail();
        $this->actingAs($user)->get(route('compras.show', $compra))
            ->assertOk()
            ->assertSee($compra->documento)
            ->assertSee('Contas a pagar');
    }
}
