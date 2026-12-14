<?php

namespace Tests\Unit;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use PHPUnit\Framework\TestCase;

class ClienteTest extends TestCase
{
    public function test_configuracao_do_model_cliente(): void
    {
        $cliente = new Cliente;

        $this->assertSame('cliente', $cliente->getTable());
        $this->assertSame([
            'nome',
            'documento',
            'email',
            'endereco',
            'telefone',
        ], $cliente->getFillable());
    }

    public function test_regras_de_validacao_de_cliente_request(): void
    {
        $request = new ClienteRequest;
        $rules = $request->rules();

        $this->assertTrue($request->authorize());
        $this->assertSame(['required', 'string', 'max:255'], $rules['nome']);
        $this->assertSame(['required', 'string', 'max:30'], $rules['documento']);
        $this->assertSame(['required', 'string', 'email:rfc', 'max:255'], $rules['email']);
        $this->assertSame(['required', 'string', 'max:255'], $rules['endereco']);
        $this->assertSame(['required', 'string', 'max:30'], $rules['telefone']);

        // Garante ausência de regras unique conforme decisão Q2:A
        foreach (['documento', 'email'] as $campo) {
            foreach ($rules[$campo] as $regra) {
                $this->assertStringNotContainsString('unique', (string) $regra);
            }
        }

        $messages = $request->messages();
        $this->assertArrayHasKey('nome.required', $messages);
        $this->assertArrayHasKey('documento.required', $messages);
        $this->assertArrayHasKey('email.email', $messages);
        $this->assertArrayHasKey('endereco.required', $messages);
        $this->assertArrayHasKey('telefone.max', $messages);
    }
}
