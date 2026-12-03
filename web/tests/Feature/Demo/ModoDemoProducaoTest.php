<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\TrocarSenha;
use App\Models\Chamado;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

// Faixa de aviso ---------------------------------------------------------------------------------------------

it('mostra a faixa "Ambiente de demonstração" só no modo demo', function () {
    config(['app.demo' => true]);
    $this->get('/login')->assertOk()->assertSee('Ambiente de demonstração com dados fictícios');

    config(['app.demo' => false]);
    $this->get('/login')->assertOk()->assertDontSee('Ambiente de demonstração com dados fictícios');
});

// Senha dos usuários de demonstração ------------------------------------------------------------------------

it('na demo, o usuário de demonstração não consegue trocar a própria senha', function () {
    config(['app.demo' => true]);
    $demo = User::factory()->gestor()->create(['email' => 'gestor@demo.test', 'password' => 'demo1234']);

    Livewire::actingAs($demo)->test(TrocarSenha::class)
        ->set('senha_atual', 'demo1234')->set('senha', 'NovaSenha123')->set('senha_confirmation', 'NovaSenha123')
        ->call('salvar')->assertHasErrors('senha_atual');

    expect(password_verify('demo1234', $demo->fresh()->password))->toBeTrue();
});

it('um usuário comum (criado por um gestor) troca a senha normalmente na demo', function () {
    config(['app.demo' => true]);
    $comum = User::factory()->atendente()->create(['email' => 'novo@exemplo.test', 'password' => 'demo1234']);

    Livewire::actingAs($comum)->test(TrocarSenha::class)
        ->set('senha_atual', 'demo1234')->set('senha', 'NovaSenha123')->set('senha_confirmation', 'NovaSenha123')
        ->call('salvar')->assertHasNoErrors();
});

// Exclusões perigosas: o sistema não tem rota de exclusão -------------------------------------------------

it('o sistema não oferece nenhuma rota de exclusão (cadastros só são desativados)', function () {
    // Route::redirect('/') responde a qualquer método; aqui só interessam rotas feitas para DELETE.
    $rotas = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => in_array('DELETE', $r->methods(), true) && count($r->methods()) === 1);

    expect($rotas)->toBeEmpty();
});

// Rate limit -------------------------------------------------------------------------------------------------

it('na demo, o login tem limite de tentativas por IP', function () {
    config(['app.demo' => true, 'demo.limite_logins_por_ip' => 3]);
    RateLimiter::clear('login-ip|127.0.0.1');

    foreach (['a@x.test', 'b@x.test', 'c@x.test'] as $email) {
        Livewire::test(Login::class)->set('email', $email)->set('password', 'errada')->call('entrar')->assertSee('E-mail ou senha incorretos');
    }

    Livewire::test(Login::class)->set('email', 'd@x.test')->set('password', 'errada')->call('entrar')
        ->assertSee('Muitas tentativas de login deste endereço');

    RateLimiter::clear('login-ip|127.0.0.1');
});

// Preparo do banco (entrypoint de produção) --------------------------------------------------------------------

it('banco:preparar só popula a demo se o banco estiver vazio', function () {
    config(['app.demo' => true]);
    // O banco de teste já tem as migrations (RefreshDatabase) e nenhum usuário.
    $existente = User::factory()->create(['email' => 'ja-existia@exemplo.test']);

    Artisan::call('banco:preparar');

    expect(User::count())->toBe(1)->and(Chamado::count())->toBe(0); // nada foi semeado em cima de um banco com dados
    expect(Artisan::output())->toContain('nada foi populado');
});

it('banco:preparar não cria dados de demonstração fora do modo demo', function () {
    config(['app.demo' => false]);

    Artisan::call('banco:preparar');

    expect(User::count())->toBe(0);
    expect(Artisan::output())->toContain('DEMO_MODE desligado');
});
