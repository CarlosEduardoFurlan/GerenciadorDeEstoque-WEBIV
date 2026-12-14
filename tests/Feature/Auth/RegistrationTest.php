<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_validation_errors_are_clear_and_shown_inline(): void
    {
        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email'])
            ->assertSessionHasErrors(['password' => 'A confirmação da senha não corresponde.']);

        $this->get('/register')
            ->assertOk()
            ->assertDontSee('Corrija os erros abaixo:')
            ->assertDontSee('alert-danger', false)
            ->assertSee('A confirmação da senha não corresponde.')
            ->assertSee('O campo nome é obrigatório.')
            ->assertSee('O campo e-mail deve ser um endereço de e-mail válido.')
            ->assertSee('O campo senha deve ter pelo menos 8 caracteres.')
            ->assertDontSee('validation.');
    }

    public function test_duplicate_registration_email_has_a_clear_message(): void
    {
        \App\Models\User::factory()->create(['email' => 'existente@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Outra pessoa',
            'email' => 'existente@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Este e-mail já está cadastrado.']);

        $this->get('/register')->assertSee('Este e-mail já está cadastrado.');
    }
}
