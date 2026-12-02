<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

it('mostra a tela de login para visitantes', function () {
    $this->get('/login')->assertOk()->assertSeeLivewire(Login::class);
});

it('entra com e-mail e senha corretos e vai para o painel', function () {
    $usuario = User::factory()->gestor()->create(['password' => 'senha-fake-123']);

    Livewire::test(Login::class)
        ->set('email', $usuario->email)
        ->set('password', 'senha-fake-123')
        ->call('entrar')
        ->assertRedirect('/painel');

    $this->assertAuthenticatedAs($usuario);
});

it('recusa senha errada com mensagem em português', function () {
    $usuario = User::factory()->create(['password' => 'senha-fake-123']);

    Livewire::test(Login::class)
        ->set('email', $usuario->email)
        ->set('password', 'senha-errada')
        ->call('entrar')
        ->assertHasErrors('email')
        ->assertSee('E-mail ou senha incorretos.');

    $this->assertGuest();
});

it('exige e-mail e senha preenchidos', function () {
    Livewire::test(Login::class)
        ->call('entrar')
        ->assertHasErrors(['email' => 'required', 'password' => 'required']);
});

it('bloqueia depois de 5 tentativas erradas seguidas', function () {
    $usuario = User::factory()->create(['password' => 'senha-fake-123']);

    $tela = Livewire::test(Login::class)->set('email', $usuario->email)->set('password', 'errada');

    foreach (range(1, 5) as $tentativa) {
        $tela->call('entrar');
    }

    // Na 6ª tentativa, mesmo com a senha CERTA, o login é recusado até o tempo passar.
    $tela->set('password', 'senha-fake-123')->call('entrar')->assertSee('Muitas tentativas');

    $this->assertGuest();
});

it('encerra a sessão ao sair (logout)', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

it('depois do logout o painel volta a exigir login', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->post('/logout');

    $this->get('/painel')->assertRedirect('/login');
});

it('não deixa um visitante usar a rota de logout', function () {
    $this->post('/logout')->assertRedirect('/login');
});

it('redireciona quem já está logado de /login para o painel', function () {
    $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/painel');
});
