<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ContaReceber;
use App\Models\FormaPagamento;
use App\Models\User;
use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContaReceberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-13 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_rotas_de_contas_e_relatorio_exigem_autenticacao(): void
    {
        $this->get(route('contas-receber.index'))->assertRedirect('/login');
        $this->get(route('contas-receber.relatorio'))->assertRedirect('/login');
        $this->get(route('contas-receber.baixa.form', 1))->assertRedirect('/login');
        $this->patch(route('contas-receber.baixa', 1), ['data_pagamento' => '2026-12-13'])
            ->assertRedirect('/login');
    }

    public function test_listagem_exibe_estado_vazio_e_pagina_de_dez(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('contas-receber.index'))
            ->assertOk()
            ->assertSee('Nenhuma conta a receber.');

        [$cliente, $forma] = $this->cadastros();
        $venda = $this->criarVenda($cliente, $forma, '2026-12-13');
        foreach (range(11, 1) as $numero) {
            $this->criarConta($venda, '2026-12-'.str_pad((string) $numero, 2, '0', STR_PAD_LEFT), '10.00');
        }

        $this->get(route('contas-receber.index'))
            ->assertOk()
            ->assertViewHas('contas', fn ($contas) => $contas->count() === 10 && $contas->total() === 11)
            ->assertSee('Mostrando 1 a 10 de 11 resultados')
            ->assertSee('Cliente de teste')
            ->assertSee('Venda '.$venda->documento)
            ->assertSeeInOrder(['01/12/2026', '02/12/2026', '03/12/2026']);
    }

    public function test_registra_baixa_unica_e_preserva_a_primeira_data(): void
    {
        [$cliente, $forma] = $this->cadastros();
        $venda = $this->criarVenda($cliente, $forma, '2026-12-01');
        $conta = $this->criarConta($venda, '2026-12-10', '25.50');
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('contas-receber.baixa.form', $conta))
            ->assertOk()
            ->assertSee('25,50');

        $this->patch(route('contas-receber.baixa', $conta), ['data_pagamento' => '2026-12-13'])
            ->assertRedirect(route('contas-receber.index'))
            ->assertSessionHas('success', 'Baixa registrada com sucesso.');
        $this->assertDatabaseHas('conta_receber', ['id' => $conta->id, 'data_pagamento' => '2026-12-13']);

        $this->patch(route('contas-receber.baixa', $conta), ['data_pagamento' => '2026-12-12'])
            ->assertRedirect(route('contas-receber.index'))
            ->assertSessionHas('error', 'Esta conta já foi recebida.');
        $this->assertDatabaseHas('conta_receber', ['id' => $conta->id, 'data_pagamento' => '2026-12-13']);
    }

    public function test_rejeita_data_invalida_ou_futura_e_conta_inexistente(): void
    {
        [$cliente, $forma] = $this->cadastros();
        $venda = $this->criarVenda($cliente, $forma, '2026-12-01');
        $conta = $this->criarConta($venda, '2026-12-10', '25.50');
        $this->actingAs(User::factory()->create());

        foreach (['', '2026-02-30', '2026-12-14'] as $data) {
            $this->from(route('contas-receber.baixa.form', $conta))
                ->patch(route('contas-receber.baixa', $conta), ['data_pagamento' => $data])
                ->assertRedirect(route('contas-receber.baixa.form', $conta))
                ->assertSessionHasErrors('data_pagamento');
        }

        $this->get(route('contas-receber.baixa.form', $conta->id + 1))->assertNotFound();
        $this->assertDatabaseHas('conta_receber', ['id' => $conta->id, 'data_pagamento' => null]);
    }

    public function test_relatorio_filtra_data_da_venda_e_totaliza_parcelas_nas_tres_categorias(): void
    {
        [$cliente, $forma] = $this->cadastros();
        $vendaInicial = $this->criarVenda($cliente, $forma, '2026-12-01');
        $vendaFinal = $this->criarVenda($cliente, $forma, '2026-12-31');
        $vendaFora = $this->criarVenda($cliente, $forma, '2026-11-30');

        $this->criarConta($vendaInicial, '2026-12-12', '20.25');
        $this->criarConta($vendaInicial, '2026-12-13', '30.10');
        $this->criarConta($vendaFinal, '2026-12-20', '5.15');
        $this->criarConta($vendaFinal, '2026-12-01', '12.34', '2026-12-13');
        $this->criarConta($vendaFora, '2026-12-12', '100.00');
        $this->criarConta($vendaFora, '2026-12-20', '200.00', '2026-12-13');

        $this->assertSame(2, DB::table('venda')->whereDate('data', '>=', '2026-12-01')->whereDate('data', '<=', '2026-12-31')->count());
        $this->assertSame(4, ContaReceber::whereHas('venda', fn ($query) => $query->whereDate('data', '>=', '2026-12-01')->whereDate('data', '<=', '2026-12-31'))->count());

        $this->actingAs(User::factory()->create())
            ->get(route('contas-receber.relatorio', [
                'gerar' => 1,
                'data_inicio' => '2026-12-01',
                'data_fim' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertViewHas('totais', [
                'pagas' => '12.34',
                'nao_pagas_vencidas' => '20.25',
                'nao_pagas_a_vencer' => '35.25',
            ])
            ->assertViewHas('contas', fn ($contas) => $contas->total() === 4)
            ->assertSee('12,34')
            ->assertSee('20,25')
            ->assertSee('35,25');
    }

    public function test_relatorio_sem_parcelas_no_periodo_exibe_totais_zero_e_rejeita_datas_invalidas(): void
    {
        [$cliente, $forma] = $this->cadastros();
        $this->criarVenda($cliente, $forma, '2026-12-13');
        $this->actingAs(User::factory()->create());

        $this->from(route('contas-receber.relatorio'))
            ->get(route('contas-receber.relatorio', [
                'gerar' => 1,
                'data_inicio' => '2026-02-30',
                'data_fim' => '2026-12-31',
            ]))
            ->assertRedirect(route('contas-receber.relatorio'))
            ->assertSessionHasErrors('data_inicio');

        $this->get(route('contas-receber.relatorio', [
            'gerar' => 1,
            'data_inicio' => '2027-01-01',
            'data_fim' => '2027-01-31',
        ]))
            ->assertOk()
            ->assertViewHas('totais', [
                'pagas' => '0.00',
                'nao_pagas_vencidas' => '0.00',
                'nao_pagas_a_vencer' => '0.00',
            ]);
    }

    public function test_relatorio_valida_periodo_e_mantem_totais_globais_ao_paginar(): void
    {
        [$cliente, $forma] = $this->cadastros();
        $venda = $this->criarVenda($cliente, $forma, '2026-12-13');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('contas-receber.relatorio'))
            ->get(route('contas-receber.relatorio', [
                'gerar' => 1,
                'data_inicio' => '2026-12-31',
                'data_fim' => '2026-12-01',
            ]))
            ->assertRedirect(route('contas-receber.relatorio'))
            ->assertSessionHasErrors('data_fim');

        foreach (range(1, 11) as $numero) {
            $this->criarConta($venda, '2026-12-20', '10.00');
        }

        $this->assertSame(11, DB::table('conta_receber')->join('venda', 'venda.id', '=', 'conta_receber.venda_id')->whereDate('venda.data', '>=', '2026-12-13')->whereDate('venda.data', '<=', '2026-12-13')->count());

        $this->get(route('contas-receber.relatorio', [
            'gerar' => 1,
            'data_inicio' => '2026-12-13',
            'data_fim' => '2026-12-13',
        ]))
            ->assertOk()
            ->assertViewHas('contas', fn ($contas) => $contas->count() === 10 && $contas->total() === 11)
            ->assertViewHas('totais.nao_pagas_a_vencer', '110.00')
            ->assertSee('data_inicio=2026-12-13')
            ->assertSee('data_fim=2026-12-13');
    }

    private function cadastros(): array
    {
        $cliente = Cliente::create([
            'nome' => 'Cliente de teste',
            'documento' => '12345678901',
            'email' => 'cliente@example.com',
            'endereco' => 'Rua de teste, 1',
            'telefone' => '65999999999',
        ]);
        $forma = FormaPagamento::create(['descricao' => 'À vista', 'numero_parcelas' => 1]);

        return [$cliente, $forma];
    }

    private function criarVenda(Cliente $cliente, FormaPagamento $forma, string $data): Venda
    {
        return Venda::create([
            'chave_registro' => (string) Str::uuid(),
            'documento' => 'VD-'.Str::upper(Str::random(6)),
            'cliente_id' => $cliente->id,
            'data' => $data,
            'forma_pagamento_id' => $forma->id,
            'valor' => '100.00',
        ]);
    }

    private function criarConta(Venda $venda, string $vencimento, string $valor, ?string $pagaEm = null): ContaReceber
    {
        return ContaReceber::create([
            'documento' => $venda->documento,
            'cliente_id' => $venda->cliente_id,
            'venda_id' => $venda->id,
            'data_vencimento' => $vencimento,
            'valor' => $valor,
            'data_pagamento' => $pagaEm,
        ]);
    }
}
