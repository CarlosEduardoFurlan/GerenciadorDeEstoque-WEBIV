<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdutoTest extends TestCase
{
    use RefreshDatabase;

    private function criarCategoria(array $overrides = []): Categoria
    {
        return Categoria::create(array_merge([
            'descricao' => 'Bebidas',
            'margem_lucro' => '30.00',
        ], $overrides));
    }

    private function criarProduto(?Categoria $categoria = null, array $overrides = []): Produto
    {
        $categoria ??= $this->criarCategoria();

        return Produto::create(array_merge([
            'descricao' => 'Café Especial',
            'valor_compra' => '100.00',
            'valor_venda' => '130.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 15,
            'arquivo' => null,
        ], $overrides));
    }

    private function arquivoPngValido(string $nome = 'produto.png'): UploadedFile
    {
        $png1x1 = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($nome, $png1x1);
    }

    public function test_rotas_de_produtos_e_arquivo_exigem_autenticacao(): void
    {
        $produto = $this->criarProduto();

        $this->get('/produtos')->assertRedirect('/login');
        $this->get('/produtos/novo')->assertRedirect('/login');
        $this->post('/produtos')->assertRedirect('/login');
        $this->get("/produtos/{$produto->id}")->assertRedirect('/login');
        $this->get("/produtos/{$produto->id}/arquivo")->assertRedirect('/login');
        $this->get("/produtos/{$produto->id}/editar")->assertRedirect('/login');
        $this->put("/produtos/{$produto->id}")->assertRedirect('/login');
        $this->delete("/produtos/{$produto->id}")->assertRedirect('/login');
    }

    public function test_formulario_informa_quando_nao_existem_categorias(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/produtos/novo')
            ->assertOk()
            ->assertSee('Nenhuma categoria cadastrada.');
    }

    public function test_usuario_autenticado_pode_cadastrar_produto_sem_arquivo(): void
    {
        $user = User::factory()->create();
        $categoria = $this->criarCategoria();

        $response = $this->actingAs($user)->post('/produtos', [
            'descricao' => 'Água Mineral 500ml',
            'valor_compra' => '2.50',
            'valor_venda' => '3.25',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 0,
        ]);

        $response->assertRedirect(route('produtos.index'));
        $response->assertSessionHas('success', 'Produto cadastrado com sucesso.');

        $this->assertDatabaseHas('produto', [
            'descricao' => 'Água Mineral 500ml',
            'valor_compra' => 2.5,
            'valor_venda' => 3.25,
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 0,
            'arquivo' => null,
        ]);
    }

    public function test_usuario_autenticado_pode_cadastrar_produto_com_imagem_no_storage(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria();

        $this->actingAs($user)->post('/produtos', [
            'descricao' => 'Café Gourmet',
            'valor_compra' => '50.00',
            'valor_venda' => '65.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 20,
            'arquivo' => $this->arquivoPngValido('cafe.png'),
        ])->assertRedirect(route('produtos.index'));

        $produtoImagem = Produto::where('descricao', 'Café Gourmet')->firstOrFail();
        $this->assertNotNull($produtoImagem->arquivo);
        $this->assertStringStartsWith('produtos/', $produtoImagem->arquivo);
        Storage::disk('public')->assertExists($produtoImagem->arquivo);

        $response = $this->actingAs($user)->post('/produtos', [
            'descricao' => 'Máquina de Café',
            'valor_compra' => '800.00',
            'valor_venda' => '1040.00',
            'categoria_id' => $categoria->id,
            'quantidade_estoque' => 3,
            'arquivo' => $this->arquivoPngValido('maquina.png'),
        ]);

        $response->assertRedirect(route('produtos.index'));
        $produtoImagem = Produto::where('descricao', 'Máquina de Café')->firstOrFail();
        $this->assertNotNull($produtoImagem->arquivo);
        Storage::disk('public')->assertExists($produtoImagem->arquivo);
    }

    public function test_cadastro_rejeita_dados_invalidos_e_nao_persiste_registro(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/produtos/novo')
            ->post('/produtos', [
                'descricao' => '',
                'valor_compra' => '0',
                'valor_venda' => '-10.00',
                'categoria_id' => 9999,
                'quantidade_estoque' => -5,
            ]);

        $response->assertRedirect('/produtos/novo');
        $response->assertSessionHasErrors([
            'descricao',
            'valor_compra',
            'valor_venda',
            'categoria_id',
            'quantidade_estoque',
        ]);
        $this->assertDatabaseCount('produto', 0);

        $categoria = $this->criarCategoria();

        $this->actingAs($user)
            ->from('/produtos/novo')
            ->post('/produtos', [
                'descricao' => 'Casas decimais inválidas',
                'valor_compra' => '10.123',
                'valor_venda' => '15.999',
                'categoria_id' => $categoria->id,
                'quantidade_estoque' => '2.5',
            ])
            ->assertRedirect('/produtos/novo')
            ->assertSessionHasErrors(['valor_compra', 'valor_venda', 'quantidade_estoque']);

        $this->assertDatabaseCount('produto', 0);
    }

    public function test_cadastro_rejeita_arquivo_com_formato_ou_tamanho_invalido_sem_gravar_no_storage(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria();

        $this->actingAs($user)
            ->from('/produtos/novo')
            ->post('/produtos', [
                'descricao' => 'Produto com arquivo txt',
                'valor_compra' => '20.00',
                'valor_venda' => '26.00',
                'categoria_id' => $categoria->id,
                'quantidade_estoque' => 5,
                'arquivo' => UploadedFile::fake()->create('notas.txt', 10, 'text/plain'),
            ])
            ->assertRedirect('/produtos/novo')
            ->assertSessionHasErrors('arquivo');

        $this->actingAs($user)
            ->from('/produtos/novo')
            ->post('/produtos', [
                'descricao' => 'Produto com arquivo grande',
                'valor_compra' => '20.00',
                'valor_venda' => '26.00',
                'categoria_id' => $categoria->id,
                'quantidade_estoque' => 5,
                'arquivo' => UploadedFile::fake()->create('grande.pdf', 2500, 'application/pdf'),
            ])
            ->assertRedirect('/produtos/novo')
            ->assertSessionHasErrors('arquivo');

        $this->assertDatabaseCount('produto', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('produtos'));
    }

    public function test_cadastro_rejeita_pdf(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria();

        $this->actingAs($user)
            ->from('/produtos/novo')
            ->post('/produtos', [
                'descricao' => 'Produto com PDF',
                'valor_compra' => '20.00',
                'valor_venda' => '26.00',
                'categoria_id' => $categoria->id,
                'quantidade_estoque' => 5,
                'arquivo' => UploadedFile::fake()->create('manual.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect('/produtos/novo')
            ->assertSessionHasErrors('arquivo');

        $this->assertDatabaseCount('produto', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('produtos'));
    }

    public function test_listagem_exibe_estado_vazio_e_pagina_de_dez_em_dez(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/produtos')
            ->assertOk()
            ->assertSee('Nenhum produto cadastrado.')
            ->assertSee('Mostrando 0 a 0 de 0 resultados')
            ->assertSee('aria-label="Página anterior"', false)
            ->assertDontSee('Showing');

        $categoria = $this->criarCategoria();

        foreach (range(1, 11) as $numero) {
            $this->criarProduto($categoria, [
                'descricao' => sprintf('Produto %02d', $numero),
            ]);
        }

        $pagina1 = $this->actingAs($user)->get('/produtos');
        $pagina1->assertOk();
        $pagina1->assertViewHas('produtos', fn ($itens) => $itens->count() === 10 && $itens->total() === 11);
        $pagina1->assertSee('Produto 01');
        $pagina1->assertSee('Bebidas');
        $pagina1->assertDontSee('Produto 11');
        $pagina1->assertSee('Mostrando 1 a 10 de 11 resultados');
        $pagina1->assertDontSee('Showing');

        $pagina2 = $this->actingAs($user)->get('/produtos?page=2');
        $pagina2->assertOk();
        $pagina2->assertViewHas('produtos', fn ($itens) => $itens->count() === 1);
        $pagina2->assertSee('Produto 11');
        $pagina2->assertSee('Mostrando 11 a 11 de 11 resultados');
    }

    public function test_usuario_autenticado_visualiza_detalhes_e_acessa_arquivo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria(['descricao' => 'Informática', 'margem_lucro' => '25.00']);
        $caminho = $this->arquivoPngValido('teclado.png')->store('produtos', 'public');
        $produto = $this->criarProduto($categoria, [
            'descricao' => 'Teclado Mecânico',
            'valor_compra' => '200.00',
            'valor_venda' => '250.00',
            'quantidade_estoque' => 8,
            'arquivo' => $caminho,
        ]);

        $this->actingAs($user)
            ->get(route('produtos.show', $produto))
            ->assertOk()
            ->assertSee('Teclado Mecânico')
            ->assertSee('Informática')
            ->assertSee('R$ 200,00')
            ->assertSee('R$ 250,00')
            ->assertSee(basename($caminho))
            ->assertSee('alt="Pré-visualização da imagem de Teclado Mecânico"', false);

        $this->actingAs($user)
            ->get(route('produtos.arquivo', $produto))
            ->assertOk();

        $produtoSemArquivo = $this->criarProduto($categoria, ['descricao' => 'Mouse', 'arquivo' => null]);

        $this->actingAs($user)
            ->get(route('produtos.arquivo', $produtoSemArquivo))
            ->assertNotFound();
    }

    public function test_edicao_mantem_substitui_e_remove_arquivo_corretamente(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria1 = $this->criarCategoria(['descricao' => 'Categoria A']);
        $categoria2 = $this->criarCategoria(['descricao' => 'Categoria B', 'margem_lucro' => '40.00']);
        $arquivoOriginal = $this->arquivoPngValido('original.png')->store('produtos', 'public');

        $produto = $this->criarProduto($categoria1, [
            'descricao' => 'Item Original',
            'arquivo' => $arquivoOriginal,
        ]);

        // 1. Mantém o arquivo atual quando nenhum novo arquivo é enviado
        $this->actingAs($user)->put(route('produtos.update', $produto), [
            'descricao' => 'Item Atualizado',
            'valor_compra' => '120.00',
            'valor_venda' => '168.00',
            'categoria_id' => $categoria2->id,
            'quantidade_estoque' => 30,
        ])->assertRedirect(route('produtos.index'))
            ->assertSessionHas('success', 'Produto atualizado com sucesso.');

        $produto->refresh();
        $this->assertSame('Item Atualizado', $produto->descricao);
        $this->assertSame($categoria2->id, $produto->categoria_id);
        $this->assertSame($arquivoOriginal, $produto->arquivo);
        Storage::disk('public')->assertExists($arquivoOriginal);

        // 2. Substitui o arquivo atual e remove o antigo do storage
        $this->actingAs($user)->put(route('produtos.update', $produto), [
            'descricao' => 'Item com Novo Anexo',
            'valor_compra' => '120.00',
            'valor_venda' => '168.00',
            'categoria_id' => $categoria2->id,
            'quantidade_estoque' => 30,
            'arquivo' => $this->arquivoPngValido('novo.png'),
        ])->assertRedirect(route('produtos.index'));

        $produto->refresh();
        $arquivoSubstituto = $produto->arquivo;
        $this->assertNotNull($arquivoSubstituto);
        $this->assertNotSame($arquivoOriginal, $arquivoSubstituto);
        Storage::disk('public')->assertMissing($arquivoOriginal);
        Storage::disk('public')->assertExists($arquivoSubstituto);

        // 3. Remove o arquivo atual quando remover_arquivo está marcado
        $this->actingAs($user)->put(route('produtos.update', $produto), [
            'descricao' => 'Item sem Anexo',
            'valor_compra' => '120.00',
            'valor_venda' => '168.00',
            'categoria_id' => $categoria2->id,
            'quantidade_estoque' => 30,
            'remover_arquivo' => '1',
        ])->assertRedirect(route('produtos.index'));

        $produto->refresh();
        $this->assertNull($produto->arquivo);
        Storage::disk('public')->assertMissing($arquivoSubstituto);
    }

    public function test_edicao_invalida_preserva_produto_e_arquivo_originais(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria();
        $arquivoOriginal = $this->arquivoPngValido('original.png')->store('produtos', 'public');
        $produto = $this->criarProduto($categoria, [
            'descricao' => 'Produto Íntegro',
            'valor_compra' => '50.00',
            'valor_venda' => '65.00',
            'arquivo' => $arquivoOriginal,
        ]);

        $this->actingAs($user)
            ->from(route('produtos.edit', $produto))
            ->put(route('produtos.update', $produto), [
                'descricao' => '',
                'valor_compra' => '-5',
                'valor_venda' => '0',
                'categoria_id' => $categoria->id,
                'quantidade_estoque' => -1,
                'arquivo' => UploadedFile::fake()->create('invalido.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('produtos.edit', $produto))
            ->assertSessionHasErrors(['descricao', 'valor_compra', 'valor_venda', 'quantidade_estoque', 'arquivo']);

        $produto->refresh();
        $this->assertSame('Produto Íntegro', $produto->descricao);
        $this->assertSame($arquivoOriginal, $produto->arquivo);
        Storage::disk('public')->assertExists($arquivoOriginal);
        $this->assertCount(1, Storage::disk('public')->allFiles('produtos'));
    }

    public function test_exclusao_remove_produto_e_arquivo_preservando_categoria(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $categoria = $this->criarCategoria();
        $arquivo = $this->arquivoPngValido('excluir.png')->store('produtos', 'public');
        $produto = $this->criarProduto($categoria, ['arquivo' => $arquivo]);

        $this->actingAs($user)
            ->delete(route('produtos.destroy', $produto))
            ->assertRedirect(route('produtos.index'))
            ->assertSessionHas('success', 'Produto excluído com sucesso.');

        $this->assertDatabaseMissing('produto', ['id' => $produto->id]);
        Storage::disk('public')->assertMissing($arquivo);
        $this->assertDatabaseHas('categoria', ['id' => $categoria->id]);
    }

    public function test_integracao_com_spec_001_recalculo_de_margem_e_bloqueio_de_exclusao_da_categoria(): void
    {
        $user = User::factory()->create();
        $categoria1 = $this->criarCategoria(['descricao' => 'Eletrônicos', 'margem_lucro' => '10.00']);
        $categoria2 = $this->criarCategoria(['descricao' => 'Papelaria', 'margem_lucro' => '20.00']);

        $produto1 = $this->criarProduto($categoria1, [
            'descricao' => 'Fone de Ouvido',
            'valor_compra' => '100.00',
            'valor_venda' => '110.00',
        ]);
        $produto2 = $this->criarProduto($categoria2, [
            'descricao' => 'Caderno',
            'valor_compra' => '20.00',
            'valor_venda' => '24.00',
        ]);

        // Relacionamento bidirecional Eloquent
        $this->assertSame($categoria1->id, $produto1->categoria->id);
        $this->assertTrue($categoria1->produtos()->whereKey($produto1->id)->exists());

        // Alteração de margem da categoria 1 recalcula apenas produtos da categoria 1
        $this->actingAs($user)->put(route('categorias.update', $categoria1), [
            'descricao' => 'Eletrônicos',
            'margem_lucro' => '30.00',
        ])->assertRedirect(route('categorias.index'));

        $this->assertSame('130.00', $produto1->fresh()->valor_venda);
        $this->assertSame('24.00', $produto2->fresh()->valor_venda);

        // Exclusão de categoria com produto vinculado é bloqueada
        $this->actingAs($user)
            ->delete(route('categorias.destroy', $categoria1))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categoria', ['id' => $categoria1->id]);
        $this->assertDatabaseHas('produto', ['id' => $produto1->id]);
    }
}
