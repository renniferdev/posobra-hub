<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\TrocarSenha;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.demo' => false]);
});

// Troca obrigatória --------------------------------------------------------------------------------------------

it('com senha provisória, qualquer tela leva para a troca de senha', function (string $rota) {
    $usuario = User::factory()->gestor()->trocarSenha()->create();

    $this->actingAs($usuario)->get(route($rota))->assertRedirect(route('senha.trocar'));
})->with(['painel', 'chamados.index', 'clientes.index', 'usuarios.index']);

it('a tela de troca abre sem menu e sem redirecionar em loop', function () {
    $usuario = User::factory()->atendente()->trocarSenha()->create();

    $this->actingAs($usuario)->get(route('senha.trocar'))->assertOk()->assertSee('Sua senha é provisória')->assertDontSee('Chamados');
});

it('no primeiro login com senha provisória, o usuário cai na troca e depois acessa o sistema', function () {
    User::factory()->atendente()->trocarSenha()->create(['email' => 'novo@exemplo.test', 'password' => 'Provisoria1']);

    Livewire::test(Login::class)->set('email', 'novo@exemplo.test')->set('password', 'Provisoria1')->call('entrar')->assertHasNoErrors();
    expect(Auth::check())->toBeTrue();

    $this->get(route('painel'))->assertRedirect(route('senha.trocar'));

    Livewire::test(TrocarSenha::class)
        ->set('senha_atual', 'Provisoria1')->set('senha', 'Definitiva22')->set('senha_confirmation', 'Definitiva22')
        ->call('salvar')->assertHasNoErrors()->assertRedirect('/painel');

    $usuario = User::firstWhere('email', 'novo@exemplo.test');
    expect($usuario->deve_trocar_senha)->toBeFalse()->and(Hash::check('Definitiva22', $usuario->password))->toBeTrue();

    $this->get(route('painel'))->assertOk();
});

it('a troca valida: senha atual certa, nova diferente, forte e confirmada', function (string $atual, string $nova, string $confirmacao, string $campo) {
    $usuario = User::factory()->trocarSenha()->create(['password' => 'Provisoria1']);

    Livewire::actingAs($usuario)->test(TrocarSenha::class)
        ->set('senha_atual', $atual)->set('senha', $nova)->set('senha_confirmation', $confirmacao)
        ->call('salvar')->assertHasErrors($campo);

    expect($usuario->fresh()->deve_trocar_senha)->toBeTrue();
})->with([
    'senha atual errada' => ['Errada123', 'Definitiva22', 'Definitiva22', 'senha_atual'],
    'igual à atual' => ['Provisoria1', 'Provisoria1', 'Provisoria1', 'senha'],
    'fraca' => ['Provisoria1', 'curta', 'curta', 'senha'],
    'confirmação diferente' => ['Provisoria1', 'Definitiva22', 'Outra33333', 'senha'],
]);

// Desativado ---------------------------------------------------------------------------------------------------

it('usuário desativado não consegue logar, mesmo com a senha certa', function () {
    User::factory()->desativado()->create(['email' => 'saiu@exemplo.test', 'password' => 'Senha1234']);

    Livewire::test(Login::class)->set('email', 'saiu@exemplo.test')->set('password', 'Senha1234')->call('entrar')
        ->assertHasErrors('email')->assertSee('Este usuário está desativado');

    expect(Auth::check())->toBeFalse();
});

it('com senha errada, o desativado recebe a mensagem genérica (não revela a conta)', function () {
    User::factory()->desativado()->create(['email' => 'saiu@exemplo.test', 'password' => 'Senha1234']);

    Livewire::test(Login::class)->set('email', 'saiu@exemplo.test')->set('password', 'Errada9999')->call('entrar')
        ->assertSee('E-mail ou senha incorretos.');
});

it('quem é desativado com a sessão aberta é deslogado na próxima requisição', function () {
    $usuario = User::factory()->atendente()->create();
    $this->actingAs($usuario)->get(route('painel'))->assertOk();

    $usuario->update(['ativo' => false]);

    $this->get(route('painel'))->assertRedirect('/login');
    expect(Auth::check())->toBeFalse();
});

// Manter conectado e olho --------------------------------------------------------------------------------------

it('"Manter conectado" vem desmarcado por padrão e, marcado, grava o token de lembrar', function () {
    $usuario = User::factory()->create(['email' => 'a@exemplo.test', 'password' => 'Senha1234', 'remember_token' => null]);

    expect((new Login)->lembrar)->toBeFalse();

    Livewire::test(Login::class)->set('email', 'a@exemplo.test')->set('password', 'Senha1234')->call('entrar');
    expect($usuario->fresh()->remember_token)->toBeNull(); // desmarcado: nada de "lembrar"

    Auth::logout();

    Livewire::test(Login::class)->set('email', 'a@exemplo.test')->set('password', 'Senha1234')->set('lembrar', true)->call('entrar');
    expect($usuario->fresh()->remember_token)->not->toBeNull();
});

it('mostra o botão de mostrar/ocultar senha nas telas de senha', function () {
    $this->get('/login')->assertSee('Mostrar senha')->assertSee('Manter conectado');

    $usuario = User::factory()->trocarSenha()->create();
    $this->actingAs($usuario)->get(route('senha.trocar'))->assertSee('Mostrar senha');

    $gestor = User::factory()->gestor()->create();
    $this->actingAs($gestor)->get(route('usuarios.create'))->assertSee('Mostrar senha')->assertSee('Gerar senha');
});
