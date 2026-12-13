<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\FormaPagamento;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class VendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_registra_itens_e_parcelas_independentes_e_usa_preco_do_catalogo(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $dados['valor'] = '1.00';
        $dados['itens'][0]['valor_unitario'] = '0.01';
        $dados['itens'][0]['valor_total'] = '0.02';

        $this->actingAs(User::factory()->create());
        $this->post(route('vendas.store'), $dados)->assertSessionHasNoErrors();

        $venda = Venda::sole();
        $this->assertSame('25.43', $venda->valor);
        $this->assertSame(['10.01', '5.41'], $venda->itens->pluck('valor_unitario')->all());
        $this->assertSame(['20.02', '5.41'], $venda->itens->pluck('valor_total')->all());
        $this->assertSame([1, 0], array_map(fn (Produto $produto) => $produto->refresh()->quantidade_estoque, $produtos));
        $this->assertSame('8.00', $produtos[0]->valor_compra);
        $this->assertSame('10.01', $produtos[0]->valor_venda);

        $contas = $venda->contasReceber;
        $this->assertSame(['8.47', '8.47', '8.49'], $contas->pluck('valor')->all());
        $this->assertSame(['2026-12-13', '2027-01-12', '2027-02-11'], $contas->pluck('data_vencimento')->map->toDateString()->all());
        $this->assertSame([$cliente->id, $cliente->id, $cliente->id], $contas->pluck('cliente_id')->all());
        $this->assertSame(['VD-001', 'VD-001', 'VD-001'], $contas->pluck('documento')->all());
        $this->assertSame([null, null, null], $contas->pluck('data_pagamento')->all());

        $this->post(route('vendas.store'), $dados)->assertRedirect(route('vendas.show', $venda));
        $this->assertDatabaseCount('venda', 1);
        $this->assertDatabaseCount('item_venda', 2);
        $this->assertDatabaseCount('conta_receber', 3);
        $this->assertSame(1, $produtos[0]->refresh()->quantidade_estoque);
    }

    public function test_estoque_insuficiente_no_segundo_item_reverte_toda_a_venda(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $dados['itens'][1]['quantidade'] = 2;

        $this->actingAs(User::factory()->create())
            ->from(route('vendas.create'))
            ->post(route('vendas.store'), $dados)
            ->assertRedirect(route('vendas.create'))
            ->assertSessionHasErrors(['itens.1.quantidade'])
            ->assertSessionHasInput('documento', 'VD-001');

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('vendas.create'))
            ->assertOk()
            ->assertSee('Estoque insuficiente para Cabo.')
            ->assertSee('value="VD-001"', false);

        $this->assertDatabaseCount('venda', 0);
        $this->assertDatabaseCount('item_venda', 0);
        $this->assertDatabaseCount('conta_receber', 0);
        $this->assertSame(3, $produtos[0]->refresh()->quantidade_estoque);
        $this->assertSame(1, $produtos[1]->refresh()->quantidade_estoque);
    }

    public function test_valida_cabecalho_e_itens_sem_registrar_dados_parciais(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();

        $this->actingAs(User::factory()->create())
            ->from(route('vendas.create'))
            ->post(route('vendas.store'), [
                'chave_registro' => 'invalida',
                'documento' => ['invalido'],
                'cliente_id' => 9999,
                'forma_pagamento_id' => 9999,
                'data' => '2026-02-30',
                'itens' => [
                    ['produto_id' => $produtos[0]->id, 'quantidade' => 0],
                    ['produto_id' => $produtos[0]->id, 'quantidade' => '1.5'],
                    ['produto_id' => 9999, 'quantidade' => 1],
                    'invalido',
                ],
            ])->assertSessionHasErrors([
                'chave_registro', 'documento', 'cliente_id', 'forma_pagamento_id', 'data',
                'itens.0.produto_id', 'itens.0.quantidade', 'itens.1.quantidade', 'itens.2.produto_id', 'itens.3',
            ]);

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('vendas.create'))
            ->assertOk()->assertSee('Corrija os campos');

        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $this->post(route('vendas.store'), [...$dados, 'itens' => []])->assertSessionHasErrors(['itens']);
        $this->assertDatabaseCount('venda', 0);
        $this->assertDatabaseCount('item_venda', 0);
        $this->assertDatabaseCount('conta_receber', 0);
    }

    public function test_centavos_residuais_nao_sao_alocados_para_parcela_de_zero_porcento(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $forma->itens()->delete();
        $forma->itens()->createMany([
            ['porcentagem' => '50.00', 'dia' => 0],
            ['porcentagem' => '50.00', 'dia' => 30],
            ['porcentagem' => '0.00', 'dia' => 60],
        ]);
        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $dados['itens'] = [['produto_id' => $produtos[1]->id, 'quantidade' => 1]];

        $this->actingAs(User::factory()->create())->post(route('vendas.store'), $dados)->assertSessionHasNoErrors();

        $this->assertSame(['2.70', '2.71', '0.00'], Venda::sole()->contasReceber->pluck('valor')->all());
    }

    public function test_rejeita_forma_inconsistente_vencimento_fora_do_limite_e_total_excessivo(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $this->actingAs(User::factory()->create());

        $forma->update(['numero_parcelas' => 4]);
        $this->post(route('vendas.store'), $dados)->assertSessionHasErrors('forma_pagamento_id');
        $forma->update(['numero_parcelas' => 3]);

        $this->post(route('vendas.store'), [...$dados, 'data' => '9999-12-01'])
            ->assertSessionHasErrors('forma_pagamento_id');

        $produtos[0]->update(['valor_venda' => '9999999999.99']);
        $this->post(route('vendas.store'), $dados)->assertSessionHasErrors('itens');

        $this->assertDatabaseCount('venda', 0);
        $this->assertDatabaseCount('conta_receber', 0);
        $this->assertSame(3, $produtos[0]->refresh()->quantidade_estoque);
    }

    public function test_falha_ao_gravar_contas_reverte_venda_e_estoque(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        DB::unprepared("CREATE TEMP TRIGGER rejeitar_conta BEFORE INSERT ON conta_receber BEGIN SELECT RAISE(ABORT, 'falha financeira'); END");
        $this->actingAs(User::factory()->create())->withoutExceptionHandling();

        try {
            $this->post(route('vendas.store'), $this->dadosVenda($cliente, $forma, $produtos));
            $this->fail('A gravação deveria falhar.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('falha financeira', $exception->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER rejeitar_conta');
        }

        $this->assertDatabaseCount('venda', 0);
        $this->assertDatabaseCount('item_venda', 0);
        $this->assertDatabaseCount('conta_receber', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(3, $produtos[0]->refresh()->quantidade_estoque);
        $this->assertSame(1, $produtos[1]->refresh()->quantidade_estoque);
    }

    public function test_worker_entrega_uma_confirmacao_com_os_dados_da_venda_no_momento_do_registro(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $dados = $this->dadosVenda($cliente, $forma, $produtos);
        $transporte = Mail::mailer('array')->getSymfonyTransport();

        $this->actingAs(User::factory()->create());
        $this->post(route('vendas.store'), $dados)->assertSessionHasNoErrors();
        $this->post(route('vendas.store'), $dados)->assertSessionHasNoErrors();

        $this->assertCount(0, $transporte->messages());
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', ['queue' => 'vendas', 'attempts' => 0]);

        $cliente->update(['email' => 'alterado@example.com', 'nome' => 'Nome alterado']);
        $produtos[0]->update(['descricao' => 'Produto alterado', 'valor_venda' => '90.00']);
        $forma->update(['descricao' => 'Forma alterada']);

        $this->artisan('queue:work', ['connection' => 'vendas', '--once' => true])->assertSuccessful();

        $mensagem = $transporte->messages()->sole()->getOriginalMessage();
        $this->assertSame('cliente@example.com', $mensagem->getTo()[0]->getAddress());
        $this->assertSame('Confirmação da venda VD-001', $mensagem->getSubject());
        foreach (['VD-001', 'Cliente Exemplo', '13/12/2026', 'Parcelado', 'Adaptador', 'Cabo',
            '10,01', '20,02', '25,43', '12/01/2027', '11/02/2027', '8,49'] as $trecho) {
            $this->assertStringContainsString($trecho, $mensagem->getHtmlBody());
        }

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_falha_no_transporte_permite_repetir_envio_sem_repetir_venda(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $this->actingAs(User::factory()->create())
            ->post(route('vendas.store'), $this->dadosVenda($cliente, $forma, $produtos))
            ->assertSessionHasNoErrors();

        $mailer = Mail::mailer('array');
        $transporteOriginal = $mailer->getSymfonyTransport();
        $transporteIndisponivel = $this->createMock(TransportInterface::class);
        $transporteIndisponivel->expects($this->once())->method('send')
            ->willThrowException(new TransportException('Transporte indisponível'));
        $mailer->setSymfonyTransport($transporteIndisponivel);
        $this->artisan('queue:work', ['connection' => 'vendas', '--once' => true])->assertSuccessful();

        $this->assertDatabaseHas('jobs', ['queue' => 'vendas', 'attempts' => 1]);
        $this->assertDatabaseCount('venda', 1);
        $this->assertDatabaseCount('conta_receber', 3);

        $mailer->setSymfonyTransport($transporteOriginal);
        $this->travel(61)->seconds();
        $this->artisan('queue:work', ['connection' => 'vendas', '--once' => true])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->assertDatabaseCount('venda', 1);
        $this->assertSame(1, $produtos[0]->refresh()->quantidade_estoque);
    }

    public function test_rollback_descarta_o_job_ja_gravado_na_transacao_da_venda(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $this->actingAs(User::factory()->create());

        try {
            DB::transaction(function () use ($cliente, $forma, $produtos): void {
                $this->post(route('vendas.store'), $this->dadosVenda($cliente, $forma, $produtos))
                    ->assertSessionHasNoErrors();
                $this->assertDatabaseCount('jobs', 1);

                throw new LogicException('rollback externo');
            });
        } catch (LogicException $exception) {
            $this->assertSame('rollback externo', $exception->getMessage());
        }

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('venda', 0);
        $this->assertDatabaseCount('conta_receber', 0);
        $this->assertSame(3, $produtos[0]->refresh()->quantidade_estoque);
    }

    public function test_visitante_precisa_entrar_para_acessar_as_rotas_de_venda(): void
    {
        $this->get(route('vendas.index'))->assertRedirect(route('login'));
        $this->get(route('vendas.create'))->assertRedirect(route('login'));
        $this->post(route('vendas.store'))->assertRedirect(route('login'));
        $this->get(route('vendas.show', 1))->assertRedirect(route('login'));
    }

    public function test_listagem_exibe_estado_vazio_e_paginas_ordenadas_de_dez_vendas(): void
    {
        [$cliente, $forma] = $this->catalogo();
        $this->actingAs(User::factory()->create());

        $this->get(route('vendas.index'))->assertOk()
            ->assertSee('Nenhuma venda registrada.')
            ->assertSee(route('vendas.create'));

        for ($numero = 1; $numero <= 11; $numero++) {
            Venda::create([
                'chave_registro' => (string) Str::uuid(),
                'cliente_id' => $cliente->id,
                'forma_pagamento_id' => $forma->id,
                'documento' => sprintf('VD-%03d', $numero),
                'data' => $numero === 11 ? '2026-12-10' : '2026-12-13',
                'valor' => '10.01',
            ]);
        }

        $this->get(route('vendas.index'))->assertOk()
            ->assertViewHas('vendas', fn ($vendas): bool => $vendas->count() === 10)
            ->assertSeeInOrder(['VD-010', 'VD-009', 'VD-001'])
            ->assertDontSee('VD-011');

        $this->get(route('vendas.index', ['page' => 2]))->assertOk()
            ->assertViewHas('vendas', fn ($vendas): bool => $vendas->count() === 1)
            ->assertSee('VD-011')
            ->assertDontSee('VD-010');
    }

    public function test_detalhe_preserva_valores_registrados_e_exibe_parcelas(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $this->actingAs(User::factory()->create())
            ->post(route('vendas.store'), $this->dadosVenda($cliente, $forma, $produtos))
            ->assertSessionHasNoErrors();

        $venda = Venda::sole();
        $produtos[0]->update(['valor_venda' => '99.99']);

        $this->get(route('vendas.show', $venda))->assertOk()
            ->assertSeeInOrder(['VD-001', 'Cliente Exemplo', '13/12/2026', 'Parcelado', 'Adaptador', '10,01', '20,02', 'Cabo'])
            ->assertSee('25,43')
            ->assertSeeInOrder(['12/01/2027', '8,47', '11/02/2027', '8,49'])
            ->assertDontSee('99,99');
        $this->get(route('vendas.show', $venda->id + 1))->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertSee(route('vendas.index'));
    }

    public function test_cadastros_vinculados_a_venda_nao_podem_ser_excluidos(): void
    {
        [$cliente, $forma, $produtos] = $this->catalogo();
        $this->actingAs(User::factory()->create())
            ->post(route('vendas.store'), $this->dadosVenda($cliente, $forma, $produtos))
            ->assertSessionHasNoErrors();

        $this->delete(route('clientes.destroy', $cliente))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHas('error');
        $this->delete(route('produtos.destroy', $produtos[0]))
            ->assertRedirect(route('produtos.index'))
            ->assertSessionHas('error');
        $this->delete(route('formas-pagamento.destroy', $forma))
            ->assertRedirect(route('formas-pagamento.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($cliente);
        $this->assertModelExists($produtos[0]);
        $this->assertModelExists($forma);
        $this->assertDatabaseCount('venda', 1);
        $this->assertDatabaseCount('item_venda', 2);
        $this->assertDatabaseCount('conta_receber', 3);
    }

    private function catalogo(): array
    {
        $cliente = Cliente::create([
            'nome' => 'Cliente Exemplo',
            'documento' => '12345678901',
            'email' => 'cliente@example.com',
            'endereco' => 'Rua Exemplo, 123',
            'telefone' => '65999999999',
        ]);
        $forma = FormaPagamento::create(['descricao' => 'Parcelado', 'numero_parcelas' => 3]);
        $forma->itens()->createMany([
            ['porcentagem' => '33.33', 'dia' => 30],
            ['porcentagem' => '33.33', 'dia' => 0],
            ['porcentagem' => '33.34', 'dia' => 60],
        ]);
        $categoria = Categoria::create(['descricao' => 'Acessórios', 'margem_lucro' => 25]);
        $produtos = [
            Produto::create(['descricao' => 'Adaptador', 'categoria_id' => $categoria->id, 'valor_compra' => 8, 'valor_venda' => '10.01', 'quantidade_estoque' => 3]),
            Produto::create(['descricao' => 'Cabo', 'categoria_id' => $categoria->id, 'valor_compra' => 4, 'valor_venda' => '5.41', 'quantidade_estoque' => 1]),
        ];

        return [$cliente, $forma, $produtos];
    }

    private function dadosVenda(Cliente $cliente, FormaPagamento $forma, array $produtos): array
    {
        return [
            'chave_registro' => (string) Str::uuid(),
            'documento' => 'VD-001',
            'cliente_id' => $cliente->id,
            'forma_pagamento_id' => $forma->id,
            'data' => '2026-12-13',
            'itens' => [
                ['produto_id' => $produtos[0]->id, 'quantidade' => 2],
                ['produto_id' => $produtos[1]->id, 'quantidade' => 1],
            ],
        ];
    }
}
