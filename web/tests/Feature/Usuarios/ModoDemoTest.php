<?php

use App\Livewire\Usuarios\Form;
use App\Livewire\Usuarios\Index;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.demo' => true]);
    $this->gestor = User::factory()->gestor()->create(['email' => 'gestor@demo.test']);
    $this->atendenteDemo = User::factory()->atendente()->create(['email' => 'atendente@demo.test']);
});

it('na demo, os 3 usuários de demonstração não podem ser alterados nem desativados', function (string $email) {
    $protegido = User::firstWhere('email', $email) ?? User::factory()->tecnico()->create(['email' => $email]);
    $outroGestor = User::factory()->gestor()->create();

    Livewire::actingAs($outroGestor)->test(Index::class)
        ->call('pedirDesativacao', $protegido->id)->set('motivo', 'Tentativa de trancar a demo')->call('confirmarDesativacao')
        ->assertSee('usuário de demonstração');

    Livewire::actingAs($outroGestor)->test(Form::class, ['usuario' => $protegido])
        ->set('name', 'Nome Alterado')->call('salvar')->assertSee('usuário de demonstração');

    Livewire::actingAs($outroGestor)->test(Form::class, ['usuario' => $protegido])
        ->set('nova_senha', 'Trancado123')->set('nova_senha_confirmation', 'Trancado123')->call('redefinirSenha')->assertSee('usuário de demonstração');

    $protegido->refresh();
    expect($protegido->ativo)->toBeTrue()->and($protegido->name)->not->toBe('Nome Alterado')->and($protegido->deve_trocar_senha)->toBeFalse();
})->with(['gestor@demo.test', 'atendente@demo.test', 'tecnico@demo.test']);

it('fora da demo, os mesmos e-mails são usuários comuns', function () {
    config(['app.demo' => false]);
    $outroGestor = User::factory()->gestor()->create();

    Livewire::actingAs($outroGestor)->test(Index::class)
        ->call('pedirDesativacao', $this->atendenteDemo->id)->set('motivo', 'Motivo qualquer')->call('confirmarDesativacao');

    expect($this->atendenteDemo->fresh()->ativo)->toBeFalse();
});

it('na demo, limita a criação de novos usuários', function () {
    config(['demo.limite_usuarios_criados' => 2]);

    $criar = fn (string $email) => Livewire::actingAs($this->gestor)->test(Form::class)
        ->set('name', 'Criado na Demo')->set('email', $email)->set('perfil', 'atendente')->set('senha', 'Senha1234')->set('senha_confirmation', 'Senha1234')
        ->call('salvar');

    $criar('um@exemplo.test')->assertHasNoErrors();
    $criar('dois@exemplo.test')->assertHasNoErrors();
    $criar('tres@exemplo.test')->assertSee('Limite da demonstração atingido');

    expect(User::where('email', 'tres@exemplo.test')->exists())->toBeFalse();
});

it('fora da demo não há limite de criação', function () {
    config(['app.demo' => false, 'demo.limite_usuarios_criados' => 0]);

    Livewire::actingAs($this->gestor)->test(Form::class)
        ->set('name', 'Sem Limite')->set('email', 'livre@exemplo.test')->set('perfil', 'atendente')->set('senha', 'Senha1234')->set('senha_confirmation', 'Senha1234')
        ->call('salvar')->assertHasNoErrors();
});

it('demo:resetar se recusa a rodar fora da demonstração', function () {
    config(['app.demo' => false]);

    expect(Artisan::call('demo:resetar'))->toBe(1)
        ->and(Artisan::output())->toContain('Recusado');
    expect(User::count())->toBe(2); // nada foi apagado
});
