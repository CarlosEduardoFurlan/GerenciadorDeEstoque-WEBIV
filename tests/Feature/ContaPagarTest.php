<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContaPagarTest extends TestCase
{
    use RefreshDatabase;

    public function test_rotas_exigem_autenticacao(): void
    {
        $this->get('/contas-pagar')->assertRedirect('/login');
        $this->get('/contas-pagar/1/baixa')->assertRedirect('/login');
        $this->patch('/contas-pagar/1/baixa')->assertRedirect('/login');
    }

    public function test_conta_inexistente_retorna_404(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/contas-pagar/1/baixa')->assertNotFound();
        $this->patch('/contas-pagar/1/baixa', ['data_pagamento' => today()->toDateString()])
            ->assertNotFound();
    }

    public function test_listagem_vazia_fica_acessivel_pelo_menu(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('contas-pagar.index'));

        $this->get('/contas-pagar')
            ->assertOk()
            ->assertSee('Nenhuma conta a pagar.');
    }

    public function test_listagem_ordena_por_vencimento_e_id_e_pagina_de_dez_em_dez(): void
    {
        $compra = $this->registrarCompraParcelada();
        $primeiraParcela = $compra->contasPagar()->oldest('data_vencimento')->firstOrFail();
        $ultimaParcela = $compra->contasPagar()->latest('data_vencimento')->firstOrFail();

        foreach (range(1, 9) as $numero) {
            $compra->contasPagar()->create([
                'documento' => "NF-ANTIGA-{$numero}",
                'fornecedor_id' => $compra->fornecedor_id,
                'data_vencimento' => $primeiraParcela->data_vencimento,
                'valor' => '1.00',
                'situacao' => 'Pendente',
            ]);
        }

        $this->get('/contas-pagar')
            ->assertOk()
            ->assertViewHas('contas', fn ($contas) => $contas->count() === 10
                && $contas->total() === 11
                && $contas->first()->is($primeiraParcela))
            ->assertSeeInOrder(['NF-1001', 'NF-ANTIGA-1', 'NF-ANTIGA-9'])
            ->assertSee('Mostrando 1 a 10 de 11 resultados');

        $this->get('/contas-pagar?page=2')
            ->assertOk()
            ->assertViewHas('contas', fn ($contas) => $contas->count() === 1 && $contas->first()->is($ultimaParcela));
    }

    public function test_parcelas_geradas_pela_compra_aparecem_na_lista_e_podem_ser_baixadas_uma_vez(): void
    {
        $this->travelTo(today()->setDate(2026, 12, 6));
        $compra = $this->registrarCompraParcelada();
        [$primeira, $segunda] = $compra->contasPagar()->oldest('data_vencimento')->get()->all();
        $parcelaAntesDaBaixa = $primeira->fresh();
        $formulario = route('contas-pagar.baixa.form', $primeira);
        $baixa = route('contas-pagar.baixa', $primeira);

        $this->assertSame(['50.00', '50.01'], [$primeira->valor, $segunda->valor]);
        $this->assertSame('100.01', $compra->valor);
        $this->assertSame(['2026-10-31', '2026-11-30'], [
            $primeira->data_vencimento->toDateString(),
            $segunda->data_vencimento->toDateString(),
        ]);
        $this->assertSame(['Pendente', 'Pendente'], [$primeira->situacao, $segunda->situacao]);
        $this->assertNull($primeira->data_pagamento);
        $this->assertNull($segunda->data_pagamento);

        $this->get(route('contas-pagar.index'))
            ->assertOk()
            ->assertSeeInOrder(['31/10/2026', 'R$ 50,00', 'Pendente', '30/11/2026', 'R$ 50,01', 'Pendente'])
            ->assertSee('Fornecedor de teste')
            ->assertSee(route('compras.show', $compra))
            ->assertSee($formulario);

        $this->get(route('compras.show', $compra))->assertOk()->assertSee($formulario);

        $this->get($formulario)
            ->assertOk()
            ->assertSee('NF-1001')
            ->assertSee('R$ 50,00')
            ->assertSee('value="2026-12-06"', false);

        $this->patch($baixa, ['data_pagamento' => '2026-10-15', 'valor' => '0.01', 'situacao' => 'Pendente'])
            ->assertRedirectToRoute('contas-pagar.index')
            ->assertSessionHas('success');

        $primeira->refresh();
        $this->assertSame('Paga', $primeira->situacao);
        $this->assertSame('2026-10-15', $primeira->data_pagamento->toDateString());
        $this->assertSame('50.00', $primeira->valor);
        $this->assertSame('Pendente', $segunda->refresh()->situacao);
        $this->assertNull($segunda->data_pagamento);

        $this->get(route('contas-pagar.index'))
            ->assertOk()->assertSee('Paga')->assertSee('15/10/2026')->assertDontSee($formulario);

        $this->get(route('compras.show', $compra))
            ->assertOk()->assertSee('Paga')->assertSee('15/10/2026')->assertDontSee($formulario);

        $this->get($formulario)
            ->assertRedirectToRoute('contas-pagar.index')
            ->assertSessionHas('error');

        $this->patch($baixa, ['data_pagamento' => '2026-12-06'])
            ->assertRedirectToRoute('contas-pagar.index')
            ->assertSessionHas('error');

        $this->assertFalse($parcelaAntesDaBaixa->baixar('2026-12-06'));
        $this->assertSame('2026-10-15', $primeira->refresh()->data_pagamento->toDateString());
    }

    public function test_rejeita_datas_invalidas_sem_alterar_a_conta(): void
    {
        $this->travelTo(today()->setDate(2026, 12, 6));
        $conta = $this->registrarCompraParcelada()->contasPagar()->firstOrFail();
        $baixa = route('contas-pagar.baixa', $conta);
        $formulario = route('contas-pagar.baixa.form', $conta);

        foreach ([null, '2026-02-30', '06/12/2026', '2026-12-07'] as $data) {
            $this->patch($baixa, ['data_pagamento' => $data])
                ->assertRedirect($formulario)
                ->assertSessionHasErrors('data_pagamento');
        }

        $resposta = $this->patch($baixa, ['data_pagamento' => ['2026-12-06']])
            ->assertRedirect($formulario)
            ->assertSessionHasErrors('data_pagamento');
        $nomeCookie = config('session.cookie');

        $this->withCookie($nomeCookie, $resposta->getCookie($nomeCookie)->getValue())
            ->get($formulario)
            ->assertOk()
            ->assertSee('Informe uma data de pagamento válida.');
        $this->assertSame('Pendente', $conta->refresh()->situacao);
        $this->assertNull($conta->data_pagamento);

        $this->patch($baixa, ['data_pagamento' => '2026-12-06'])
            ->assertRedirectToRoute('contas-pagar.index')
            ->assertSessionHas('success');
        $this->assertSame('2026-12-06', $conta->refresh()->data_pagamento->toDateString());
    }

    private function registrarCompraParcelada(): Compra
    {
        $fornecedor = Fornecedor::create([
            'nome' => 'Fornecedor de teste',
            'documento' => '12.345.678/0001-90',
            'email' => 'fornecedor@teste.com',
            'endereco' => 'Rua das Compras, 10',
            'telefone' => '(65) 99999-0000',
        ]);
        $forma = FormaPagamento::create(['descricao' => '30/60 dias', 'numero_parcelas' => 2]);
        $forma->itens()->createMany([
            ['porcentagem' => '50.00', 'dia' => 30],
            ['porcentagem' => '50.00', 'dia' => 60],
        ]);
        $categoria = Categoria::create(['descricao' => 'Insumos', 'margem_lucro' => '10.00']);
        $produtos = [];
        foreach (['Café', 'Açúcar'] as $descricao) {
            $produtos[] = Produto::create([
                'descricao' => $descricao,
                'categoria_id' => $categoria->id,
                'valor_compra' => '10.00',
                'valor_venda' => '11.00',
                'quantidade_estoque' => 0,
            ]);
        }

        $this->actingAs(User::factory()->create())->post(route('compras.store'), [
            'documento' => 'NF-1001',
            'fornecedor_id' => $fornecedor->id,
            'forma_pagamento_id' => $forma->id,
            'data' => '2026-10-01',
            'itens' => [
                ['produto_id' => $produtos[0]->id, 'quantidade' => 1, 'valor_unitario' => '60.00'],
                ['produto_id' => $produtos[1]->id, 'quantidade' => 1, 'valor_unitario' => '40.01'],
            ],
        ])->assertRedirectToRoute('compras.index');

        return Compra::firstOrFail();
    }
}
