<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AtualizacaoProdutoAposCompraTest extends TestCase
{
    use RefreshDatabase;

    private function criarFornecedor(): Fornecedor
    {
        return Fornecedor::create([
            'nome' => 'Fornecedor Spec 006',
            'documento' => '11.222.333/0001-81',
            'email' => 'spec006@fornecedor.test',
            'endereco' => 'Av. Central, 100',
            'telefone' => '(65) 99999-1111',
        ]);
    }

    private function criarFormaPagamento(int $parcelas = 1): FormaPagamento
    {
        $forma = FormaPagamento::create([
            'descricao' => "{$parcelas}x",
            'numero_parcelas' => $parcelas,
        ]);

        if ($parcelas === 1) {
            $forma->itens()->create(['porcentagem' => '100.00', 'dia' => 30]);
        } elseif ($parcelas === 2) {
            $forma->itens()->createMany([
                ['porcentagem' => '50.00', 'dia' => 30],
                ['porcentagem' => '50.00', 'dia' => 60],
            ]);
        } elseif ($parcelas === 3) {
            $forma->itens()->createMany([
                ['porcentagem' => '33.33', 'dia' => 30],
                ['porcentagem' => '33.33', 'dia' => 60],
                ['porcentagem' => '33.34', 'dia' => 90],
            ]);
        }

        return $forma->load('itens');
    }

    private function criarProduto(Categoria $categoria, array $overrides = []): Produto
    {
        return Produto::create(array_merge([
            'descricao' => 'Produto Teste',
            'valor_compra' => '10.00',
            'valor_venda' => '12.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 5,
            'arquivo' => null,
        ], $overrides));
    }

    public function test_compra_valida_atualiza_valor_compra_sem_media_e_recalcula_valor_venda_pela_margem_da_categoria(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(3);

        $cat20 = Categoria::create(['descricao' => 'Margem 20%', 'margem_lucro' => '20.00']);
        $cat0 = Categoria::create(['descricao' => 'Margem 0%', 'margem_lucro' => '0.00']);
        $cat30 = Categoria::create(['descricao' => 'Margem 30%', 'margem_lucro' => '30.00']);

        $produto1 = $this->criarProduto($cat20, [
            'descricao' => 'Café',
            'valor_compra' => '10.00',
            'valor_venda' => '12.00',
            'quantidade_estoque' => 5,
        ]);
        $produto2 = $this->criarProduto($cat0, [
            'descricao' => 'Sal',
            'valor_compra' => '10.00',
            'valor_venda' => '10.00',
            'quantidade_estoque' => 2,
        ]);
        $produto3 = $this->criarProduto($cat30, [
            'descricao' => 'Parafuso',
            'valor_compra' => '0.10',
            'valor_venda' => '0.13',
            'quantidade_estoque' => 100,
        ]);
        $produtoForaDaCompra = $this->criarProduto($cat20, [
            'descricao' => 'Produto Fora',
            'valor_compra' => '40.00',
            'valor_venda' => '48.00',
            'quantidade_estoque' => 7,
        ]);

        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-006-1',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-05',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto1->id, 'quantidade' => 10, 'valor_unitario' => '15.00'],
                ['produto_id' => $produto2->id, 'quantidade' => 4, 'valor_unitario' => '25.50'],
                ['produto_id' => $produto3->id, 'quantidade' => 50, 'valor_unitario' => '0.05'],
            ],
        ])->assertRedirect(route('compras.index'));

        // Produto 1: valor_compra = 15.00 (sem média entre 10 e 15), valor_venda = 15.00 * 1.20 = 18.00
        $produto1->refresh();
        $this->assertSame('15.00', $produto1->valor_compra);
        $this->assertSame('18.00', $produto1->valor_venda);
        $this->assertSame(15, $produto1->quantidade_estoque);

        // Produto 2 (margem 0%): valor_compra = 25.50, valor_venda = 25.50
        $produto2->refresh();
        $this->assertSame('25.50', $produto2->valor_compra);
        $this->assertSame('25.50', $produto2->valor_venda);
        $this->assertSame(6, $produto2->quantidade_estoque);

        // Produto 3 (meio centavo: 0.05 * 1.30 = 0.065 -> 0.07)
        $produto3->refresh();
        $this->assertSame('0.05', $produto3->valor_compra);
        $this->assertSame('0.07', $produto3->valor_venda);
        $this->assertSame(150, $produto3->quantidade_estoque);

        // Produto fora da compra permanece intacto
        $produtoForaDaCompra->refresh();
        $this->assertSame('40.00', $produtoForaDaCompra->valor_compra);
        $this->assertSame('48.00', $produtoForaDaCompra->valor_venda);
        $this->assertSame(7, $produtoForaDaCompra->quantidade_estoque);
    }

    public function test_compra_recalcula_valor_venda_mesmo_com_custo_igual_ao_anterior_e_preco_manual(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(1);
        $categoria = Categoria::create(['descricao' => 'Bebidas', 'margem_lucro' => '20.00']);

        $produto = $this->criarProduto($categoria, [
            'valor_compra' => '10.00',
            'valor_venda' => '19.00', // definido manualmente na Spec 002
            'quantidade_estoque' => 5,
        ]);

        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-006-MANUAL',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-05',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto->id, 'quantidade' => 3, 'valor_unitario' => '10.00'],
            ],
        ])->assertRedirect(route('compras.index'));

        $produto->refresh();
        $this->assertSame('10.00', $produto->valor_compra);
        $this->assertSame('12.00', $produto->valor_venda);
        $this->assertSame(8, $produto->quantidade_estoque);
    }

    public function test_compras_sucessivas_atualizam_pela_ordem_de_registro_inclusive_em_reducao_e_data_retroativa(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(1);
        $categoria = Categoria::create(['descricao' => 'Eletrônicos', 'margem_lucro' => '30.00']);
        $produto = $this->criarProduto($categoria, [
            'valor_compra' => '50.00',
            'valor_venda' => '65.00',
            'quantidade_estoque' => 0,
        ]);

        // Compra 1: sobe para 100.00 -> venda 130.00
        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-SEQ-1',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-05',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto->id, 'quantidade' => 2, 'valor_unitario' => '100.00'],
            ],
        ])->assertRedirect(route('compras.index'));

        $produto->refresh();
        $this->assertSame('100.00', $produto->valor_compra);
        $this->assertSame('130.00', $produto->valor_venda);

        // Compra 2: cai para 80.00 -> venda 104.00 (NÃO média aritmética 90.00)
        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-SEQ-2',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-05',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto->id, 'quantidade' => 2, 'valor_unitario' => '80.00'],
            ],
        ])->assertRedirect(route('compras.index'));

        $produto->refresh();
        $this->assertSame('80.00', $produto->valor_compra);
        $this->assertSame('104.00', $produto->valor_venda);

        // Compra 3 com data retroativa (2026-11-20): segue ordem de registro -> 90.00 / 117.00
        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-SEQ-3-RETRO',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-11-20',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto->id, 'quantidade' => 1, 'valor_unitario' => '90.00'],
            ],
        ])->assertRedirect(route('compras.index'));

        $produto->refresh();
        $this->assertSame('90.00', $produto->valor_compra);
        $this->assertSame('117.00', $produto->valor_venda);
        $this->assertSame(5, $produto->quantidade_estoque);

        // Consultar compras posteriormente não reaplica atualizações
        $primeiraCompra = Compra::where('documento', 'NF-SEQ-1')->firstOrFail();
        $this->actingAs($user)->get(route('compras.show', $primeiraCompra))->assertOk();

        $produto->refresh();
        $this->assertSame('90.00', $produto->valor_compra);
        $this->assertSame('117.00', $produto->valor_venda);
        $this->assertSame(5, $produto->quantidade_estoque);
    }

    public function test_compra_invalida_nao_altera_valor_compra_nem_valor_venda_dos_produtos(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(1);
        $categoria = Categoria::create(['descricao' => 'Insumos', 'margem_lucro' => '25.00']);
        $produto = $this->criarProduto($categoria, [
            'valor_compra' => '20.00',
            'valor_venda' => '25.00',
            'quantidade_estoque' => 10,
        ]);

        $this->actingAs($user)
            ->from('/compras/nova')
            ->post('/compras', [
                'documento' => 'NF-INV-1',
                'fornecedor_id' => $fornecedor->id,
                'data' => '2026-12-05',
                'forma_pagamento_id' => $forma->id,
                'itens' => [
                    ['produto_id' => $produto->id, 'quantidade' => 2, 'valor_unitario' => '0.00'],
                ],
            ])
            ->assertRedirect('/compras/nova')
            ->assertSessionHasErrors(['itens.0.valor_unitario']);

        $this->actingAs($user)
            ->from('/compras/nova')
            ->post('/compras', [
                'documento' => 'NF-INV-2',
                'fornecedor_id' => $fornecedor->id,
                'data' => '2026-12-05',
                'forma_pagamento_id' => $forma->id,
                'itens' => [
                    ['produto_id' => $produto->id, 'quantidade' => 2, 'valor_unitario' => '15.999'],
                ],
            ])
            ->assertRedirect('/compras/nova')
            ->assertSessionHasErrors(['itens.0.valor_unitario']);

        $this->assertDatabaseCount('compra', 0);
        $this->assertDatabaseCount('item_compra', 0);
        $this->assertDatabaseCount('conta_pagar', 0);

        $produto->refresh();
        $this->assertSame('20.00', $produto->valor_compra);
        $this->assertSame('25.00', $produto->valor_venda);
        $this->assertSame(10, $produto->quantidade_estoque);
    }

    public function test_falha_durante_atualizacao_financeira_reverte_toda_a_transacao_da_compra(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(2);
        $categoria = Categoria::create(['descricao' => 'Transação', 'margem_lucro' => '30.00']);

        $produto1 = $this->criarProduto($categoria, [
            'descricao' => 'Item 1',
            'valor_compra' => '10.00',
            'valor_venda' => '13.00',
            'quantidade_estoque' => 5,
        ]);
        $produto2 = $this->criarProduto($categoria, [
            'descricao' => 'Item 2',
            'valor_compra' => '20.00',
            'valor_venda' => '26.00',
            'quantidade_estoque' => 8,
        ]);

        // Falha simulada quando o segundo produto tentar gravar valor_venda = 260 (200.00 * 1.30)
        DB::statement("CREATE TRIGGER impedir_atualizacao_produto BEFORE UPDATE ON produto WHEN NEW.valor_venda = 260 BEGIN SELECT RAISE(ABORT, 'falha simulada spec 006'); END");

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->post('/compras', [
                'documento' => 'NF-ROLLBACK',
                'fornecedor_id' => $fornecedor->id,
                'data' => '2026-12-05',
                'forma_pagamento_id' => $forma->id,
                'itens' => [
                    ['produto_id' => $produto1->id, 'quantidade' => 4, 'valor_unitario' => '100.00'],
                    ['produto_id' => $produto2->id, 'quantidade' => 2, 'valor_unitario' => '200.00'],
                ],
            ]);
            $this->fail('A falha simulada deveria interromper e reverter toda a transação.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('falha simulada spec 006', $exception->getMessage());
        }

        $this->assertDatabaseCount('compra', 0);
        $this->assertDatabaseCount('item_compra', 0);
        $this->assertDatabaseCount('conta_pagar', 0);

        $produto1->refresh();
        $this->assertSame('10.00', $produto1->valor_compra);
        $this->assertSame('13.00', $produto1->valor_venda);
        $this->assertSame(5, $produto1->quantidade_estoque);

        $produto2->refresh();
        $this->assertSame('20.00', $produto2->valor_compra);
        $this->assertSame('26.00', $produto2->valor_venda);
        $this->assertSame(8, $produto2->quantidade_estoque);
    }

    public function test_alteracao_de_margem_da_categoria_apos_compra_recalcula_sobre_novo_valor_compra(): void
    {
        $user = User::factory()->create();
        $fornecedor = $this->criarFornecedor();
        $forma = $this->criarFormaPagamento(1);
        $categoria = Categoria::create(['descricao' => 'Alimentos', 'margem_lucro' => '20.00']);
        $produto = $this->criarProduto($categoria, [
            'valor_compra' => '10.00',
            'valor_venda' => '12.00',
            'quantidade_estoque' => 5,
        ]);

        // Compra altera valor_compra para 50.00 e valor_venda para 60.00
        $this->actingAs($user)->post('/compras', [
            'documento' => 'NF-INT-001',
            'fornecedor_id' => $fornecedor->id,
            'data' => '2026-12-05',
            'forma_pagamento_id' => $forma->id,
            'itens' => [
                ['produto_id' => $produto->id, 'quantidade' => 5, 'valor_unitario' => '50.00'],
            ],
        ])->assertRedirect(route('compras.index'));

        $produto->refresh();
        $this->assertSame('50.00', $produto->valor_compra);
        $this->assertSame('60.00', $produto->valor_venda);

        // Alterar margem da categoria para 30% recalcula sobre o novo valor_compra (50.00 -> 65.00)
        $this->actingAs($user)->put(route('categorias.update', $categoria), [
            'descricao' => 'Alimentos',
            'margem_lucro' => '30.00',
        ])->assertRedirect(route('categorias.index'));

        $produto->refresh();
        $this->assertSame('50.00', $produto->valor_compra);
        $this->assertSame('65.00', $produto->valor_venda);
    }
}
