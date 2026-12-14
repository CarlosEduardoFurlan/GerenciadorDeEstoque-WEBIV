<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\FormaPagamento;
use App\Models\User;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;

    private function criarCliente(array $overrides = []): Cliente
    {
        return Cliente::create(array_merge([
            'nome' => 'Maria Oliveira',
            'documento' => '123.456.789-00',
            'email' => 'maria@cliente.test',
            'endereco' => 'Rua das Flores, 120',
            'telefone' => '(65) 99999-1234',
        ], $overrides));
    }

    public function test_rotas_de_clientes_exigem_autenticacao(): void
    {
        $cliente = $this->criarCliente();

        $this->get('/clientes')->assertRedirect('/login');
        $this->get('/clientes/novo')->assertRedirect('/login');
        $this->post('/clientes')->assertRedirect('/login');
        $this->get("/clientes/{$cliente->id}")->assertRedirect('/login');
        $this->get("/clientes/{$cliente->id}/editar")->assertRedirect('/login');
        $this->put("/clientes/{$cliente->id}")->assertRedirect('/login');
        $this->delete("/clientes/{$cliente->id}")->assertRedirect('/login');
    }

    public function test_usuario_autenticado_pode_cadastrar_cliente_e_repetir_documento_ou_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/clientes/novo')
            ->assertOk()
            ->assertSee('Novo cliente');

        $this->actingAs($user)->post('/clientes', [
            'nome' => 'João da Silva',
            'documento' => 'PASSAPORTE-BR-001',
            'email' => 'contato@empresa.test',
            'endereco' => 'Av. Paulista, 1000',
            'telefone' => '(11) 98888-7777',
        ])->assertRedirect(route('clientes.index'))
            ->assertSessionHas('success', 'Cliente cadastrado com sucesso.');

        $this->assertDatabaseHas('cliente', [
            'nome' => 'João da Silva',
            'documento' => 'PASSAPORTE-BR-001',
            'email' => 'contato@empresa.test',
            'endereco' => 'Av. Paulista, 1000',
            'telefone' => '(11) 98888-7777',
        ]);

        // Sem restrição de unicidade em documento ou e-mail (Q2:A)
        $this->actingAs($user)->post('/clientes', [
            'nome' => 'João da Silva Filial',
            'documento' => 'PASSAPORTE-BR-001',
            'email' => 'contato@empresa.test',
            'endereco' => 'Av. Paulista, 2000',
            'telefone' => '(11) 97777-6666',
        ])->assertRedirect(route('clientes.index'))
            ->assertSessionHas('success', 'Cliente cadastrado com sucesso.');

        $this->assertDatabaseCount('cliente', 2);
    }

    public function test_cadastro_rejeita_campos_obrigatorios_vazios_email_invalido_e_excesso_de_caracteres_preservando_old(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/clientes/novo')
            ->post('/clientes', [
                'nome' => '',
                'documento' => '',
                'email' => 'email-invalido',
                'endereco' => '',
                'telefone' => '',
            ])
            ->assertRedirect('/clientes/novo')
            ->assertSessionHasErrors(['nome', 'documento', 'email', 'endereco', 'telefone']);

        $this->actingAs($user)
            ->get('/clientes/novo')
            ->assertSee('email-invalido');

        $this->actingAs($user)
            ->from('/clientes/novo')
            ->post('/clientes', [
                'nome' => str_repeat('A', 256),
                'documento' => str_repeat('1', 31),
                'email' => 'valido@teste.com',
                'endereco' => str_repeat('B', 256),
                'telefone' => str_repeat('9', 31),
            ])
            ->assertRedirect('/clientes/novo')
            ->assertSessionHasErrors(['nome', 'documento', 'endereco', 'telefone']);

        $this->assertDatabaseCount('cliente', 0);
    }

    public function test_listagem_exibe_estado_vazio_ordena_por_nome_e_pagina_de_dez_em_dez(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/clientes')
            ->assertOk()
            ->assertSee('Nenhum cliente cadastrado.')
            ->assertSee('Mostrando 0 a 0 de 0 resultados');

        // Cadastra em ordem reversa para comprovar ordenação alfabética por nome
        foreach (range(11, 1) as $numero) {
            $this->criarCliente([
                'nome' => sprintf('Cliente %02d', $numero),
            ]);
        }

        $pagina1 = $this->actingAs($user)->get('/clientes');
        $pagina1->assertOk();
        $pagina1->assertViewHas('clientes', fn ($itens) => $itens->count() === 10 && $itens->total() === 11);
        $pagina1->assertSee('Cliente 01');
        $pagina1->assertSee('Cliente 10');
        $pagina1->assertDontSee('Cliente 11');
        $pagina1->assertSee('Mostrando 1 a 10 de 11 resultados');

        $pagina2 = $this->actingAs($user)->get('/clientes?page=2');
        $pagina2->assertOk();
        $pagina2->assertViewHas('clientes', fn ($itens) => $itens->count() === 1);
        $pagina2->assertSee('Cliente 11');
        $pagina2->assertSee('Mostrando 11 a 11 de 11 resultados');
    }

    public function test_usuario_autenticado_visualiza_detalhes_e_recebe_404_para_id_inexistente(): void
    {
        $user = User::factory()->create();
        $cliente = $this->criarCliente([
            'nome' => 'Carlos Pereira',
            'documento' => '98.765.432/0001-10',
            'email' => 'carlos@cliente.test',
            'endereco' => 'Rua Sete de Setembro, 45',
            'telefone' => '(65) 3333-4444',
        ]);

        $this->actingAs($user)
            ->get(route('clientes.show', $cliente))
            ->assertOk()
            ->assertSee('Detalhes do Cliente')
            ->assertSee('Carlos Pereira')
            ->assertSee('98.765.432/0001-10')
            ->assertSee('carlos@cliente.test')
            ->assertSee('Rua Sete de Setembro, 45')
            ->assertSee('(65) 3333-4444');

        $this->actingAs($user)->get('/clientes/99999')->assertNotFound();
    }

    public function test_usuario_autenticado_pode_editar_cliente_e_edicao_invalida_preserva_dados_originais(): void
    {
        $user = User::factory()->create();
        $cliente = $this->criarCliente([
            'nome' => 'Cliente Original',
            'email' => 'original@cliente.test',
        ]);

        $this->actingAs($user)
            ->get(route('clientes.edit', $cliente))
            ->assertOk()
            ->assertSee('Editar cliente')
            ->assertSee('Cliente Original');

        $this->actingAs($user)->put(route('clientes.update', $cliente), [
            'nome' => 'Cliente Atualizado',
            'documento' => 'DOC-2026',
            'email' => 'atualizado@cliente.test',
            'endereco' => 'Av. Brasil, 500',
            'telefone' => '(65) 99111-2222',
        ])->assertRedirect(route('clientes.index'))
            ->assertSessionHas('success', 'Cliente atualizado com sucesso.');

        $this->assertDatabaseCount('cliente', 1);
        $this->assertDatabaseHas('cliente', [
            'id' => $cliente->id,
            'nome' => 'Cliente Atualizado',
            'documento' => 'DOC-2026',
            'email' => 'atualizado@cliente.test',
            'endereco' => 'Av. Brasil, 500',
            'telefone' => '(65) 99111-2222',
        ]);

        $this->actingAs($user)
            ->from(route('clientes.edit', $cliente))
            ->put(route('clientes.update', $cliente), [
                'nome' => '',
                'documento' => 'DOC-2026',
                'email' => 'invalido',
                'endereco' => 'Av. Brasil, 500',
                'telefone' => '(65) 99111-2222',
            ])
            ->assertRedirect(route('clientes.edit', $cliente))
            ->assertSessionHasErrors(['nome', 'email']);

        $this->assertDatabaseHas('cliente', [
            'id' => $cliente->id,
            'nome' => 'Cliente Atualizado',
            'email' => 'atualizado@cliente.test',
        ]);

        $this->actingAs($user)->get('/clientes/99999/editar')->assertNotFound();
    }

    public function test_exclusao_remove_cliente_sem_vinculos_e_retorna_404_para_id_inexistente(): void
    {
        $user = User::factory()->create();
        $cliente = $this->criarCliente();

        $this->actingAs($user)
            ->delete(route('clientes.destroy', $cliente))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHas('success', 'Cliente excluído com sucesso.');

        $this->assertDatabaseMissing('cliente', ['id' => $cliente->id]);

        $this->actingAs($user)->delete('/clientes/99999')->assertNotFound();
    }

    public function test_exclusao_e_bloqueada_quando_existem_vendas_e_contas_a_receber(): void
    {
        $user = User::factory()->create();
        $clienteComVenda = $this->criarCliente(['nome' => 'Cliente com Venda']);
        $clienteComConta = $this->criarCliente(['nome' => 'Cliente com Conta']);
        $clienteLivre = $this->criarCliente(['nome' => 'Cliente Livre']);

        $forma = FormaPagamento::create(['descricao' => 'À vista', 'numero_parcelas' => 1]);
        $dadosVenda = [
            'documento' => 'VD-001',
            'forma_pagamento_id' => $forma->id,
            'data' => '2026-12-13',
            'valor' => '10.00',
        ];
        Venda::create([...$dadosVenda, 'chave_registro' => (string) Str::uuid(), 'cliente_id' => $clienteComVenda->id]);
        $vendaComConta = Venda::create([
            ...$dadosVenda, 'chave_registro' => (string) Str::uuid(), 'cliente_id' => $clienteComConta->id,
        ]);
        $vendaComConta->contasReceber()->create([
            'documento' => $vendaComConta->documento,
            'cliente_id' => $clienteComConta->id,
            'data_vencimento' => $vendaComConta->data,
            'valor' => $vendaComConta->valor,
        ]);

        $this->actingAs($user)
            ->delete(route('clientes.destroy', $clienteComVenda))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHas('error', 'Este cliente possui registros vinculados e não pode ser excluído.');

        $this->actingAs($user)
            ->delete(route('clientes.destroy', $clienteComConta))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHas('error', 'Este cliente possui registros vinculados e não pode ser excluído.');

        $this->actingAs($user)
            ->delete(route('clientes.destroy', $clienteLivre))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHas('success', 'Cliente excluído com sucesso.');

        $this->assertDatabaseHas('cliente', ['id' => $clienteComVenda->id]);
        $this->assertDatabaseHas('cliente', ['id' => $clienteComConta->id]);
        $this->assertDatabaseMissing('cliente', ['id' => $clienteLivre->id]);
    }
}
